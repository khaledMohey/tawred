<?php

namespace App\Domain\Sales\Services;

use App\Domain\Inventory\Services\FifoAllocator;
use App\Domain\Shared\Services\CashboxService;
use App\Domain\Shared\Services\DocumentNumberGenerator;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\SaleBatchAllocation;
use App\Models\SaleInvoice;
use App\Models\SaleInvoiceItem;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SaleService
{
    public function __construct(
        protected DocumentNumberGenerator $numbers,
        protected CashboxService $cashbox,
        protected FifoAllocator $fifo,
    ) {}

    public function previewItems(int $warehouseId, array $items): array
    {
        $result = [];
        foreach ($items as $item) {
            $preview = $this->fifo->preview(
                (int) $item['product_id'],
                $warehouseId,
                (float) $item['quantity'],
            );
            $result[] = array_merge(['product_id' => (int) $item['product_id'], 'quantity' => (float) $item['quantity']], $preview);
        }

        return $result;
    }

    public function create(array $data, int $userId): SaleInvoice
    {
        return DB::transaction(function () use ($data, $userId) {
            $items = $data['items'] ?? [];
            if (count($items) === 0) {
                throw new RuntimeException('يجب إضافة بنود للفاتورة.');
            }

            $invoice = SaleInvoice::create([
                'number' => $this->numbers->next('SAL', 'sale_invoices'),
                'customer_id' => $data['customer_id'],
                'warehouse_id' => $data['warehouse_id'],
                'invoice_date' => $data['invoice_date'],
                'due_date' => $data['due_date'] ?? null,
                'status' => 'draft',
                'payment_status' => 'unpaid',
                'subtotal' => 0,
                'cost_total' => 0,
                'profit_total' => 0,
                'paid_amount' => 0,
                'notes' => $data['notes'] ?? null,
                'created_by' => $userId,
            ]);

            $subtotal = 0.0;
            $costTotal = 0.0;

            foreach ($items as $item) {
                $preview = $this->fifo->preview(
                    (int) $item['product_id'],
                    (int) $data['warehouse_id'],
                    (float) $item['quantity'],
                );

                SaleInvoiceItem::create([
                    'sale_invoice_id' => $invoice->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $preview['unit_price'],
                    'unit_cost' => $preview['unit_cost'],
                    'line_total' => $preview['line_total'],
                    'line_cost' => $preview['line_cost'],
                    'line_profit' => $preview['line_profit'],
                ]);

                $subtotal += $preview['line_total'];
                $costTotal += $preview['line_cost'];
            }

            $invoice->update([
                'subtotal' => round($subtotal, 2),
                'cost_total' => round($costTotal, 2),
                'profit_total' => round($subtotal - $costTotal, 2),
            ]);

            $paidAmount = (float) ($data['paid_amount'] ?? 0);

            if (! empty($data['post'])) {
                $this->post($invoice->fresh('items'), $paidAmount, $userId);
            }

            return $invoice->fresh(['items.product', 'items.allocations.batch', 'customer', 'warehouse']);
        });
    }

    public function post(SaleInvoice $invoice, float $paidAmount = 0, ?int $userId = null): SaleInvoice
    {
        if ($invoice->status !== 'draft') {
            throw new RuntimeException('الفاتورة ليست مسودة.');
        }

        return DB::transaction(function () use ($invoice, $paidAmount, $userId) {
            $invoice->load('items');

            if ($invoice->items->isEmpty()) {
                throw new RuntimeException('لا يمكن ترحيل فاتورة بدون بنود.');
            }

            $subtotal = 0.0;
            $costTotal = 0.0;

            foreach ($invoice->items as $item) {
                $allocated = $this->fifo->allocateAndDeduct(
                    (int) $item->product_id,
                    (int) $invoice->warehouse_id,
                    (float) $item->quantity,
                );

                foreach ($allocated['allocations'] as $allocation) {
                    SaleBatchAllocation::create([
                        'sale_invoice_item_id' => $item->id,
                        'inventory_batch_id' => $allocation['inventory_batch_id'],
                        'quantity' => $allocation['quantity'],
                        'unit_cost' => $allocation['unit_cost'],
                        'unit_price' => $allocation['unit_price'],
                        'cost_total' => $allocation['cost_total'],
                        'sale_total' => $allocation['sale_total'],
                    ]);
                }

                $item->update([
                    'unit_price' => $allocated['unit_price'],
                    'unit_cost' => $allocated['unit_cost'],
                    'line_total' => $allocated['line_total'],
                    'line_cost' => $allocated['line_cost'],
                    'line_profit' => $allocated['line_profit'],
                ]);

                $subtotal += $allocated['line_total'];
                $costTotal += $allocated['line_cost'];
            }

            $invoice->update([
                'status' => 'posted',
                'posted_at' => now(),
                'subtotal' => round($subtotal, 2),
                'cost_total' => round($costTotal, 2),
                'profit_total' => round($subtotal - $costTotal, 2),
                'paid_amount' => 0,
            ]);

            if ($paidAmount < 0 || $paidAmount - (float) $invoice->subtotal > 0.0001) {
                throw new RuntimeException('المبلغ المدفوع غير صالح.');
            }

            if ($paidAmount > 0) {
                $this->registerPayment($invoice->fresh(), $paidAmount, $userId, $invoice->invoice_date->toDateString());
            } else {
                $invoice->refreshPaymentStatus();
            }

            return $invoice->fresh(['items.product', 'items.allocations.batch', 'customer', 'warehouse']);
        });
    }

    public function registerPayment(SaleInvoice $invoice, float $amount, ?int $userId = null, ?string $date = null): Payment
    {
        if ($invoice->status !== 'posted') {
            throw new RuntimeException('يمكن التحصيل فقط على فاتورة مُرحّلة.');
        }

        if ($amount <= 0) {
            throw new RuntimeException('مبلغ التحصيل غير صالح.');
        }

        $remaining = $invoice->remainingAmount();
        if ($amount - $remaining > 0.0001) {
            throw new RuntimeException('المبلغ أكبر من المتبقي على الفاتورة.');
        }

        return DB::transaction(function () use ($invoice, $amount, $userId, $date) {
            $payment = Payment::create([
                'number' => $this->numbers->next('REC', 'payments'),
                'direction' => 'in',
                'party_type' => 'customer',
                'party_id' => $invoice->customer_id,
                'amount' => $amount,
                'payment_date' => $date ?: now()->toDateString(),
                'method' => 'cash',
                'reference_type' => SaleInvoice::class,
                'reference_id' => $invoice->id,
                'notes' => 'تحصيل فاتورة بيع '.$invoice->number,
                'created_by' => $userId,
            ]);

            PaymentAllocation::create([
                'payment_id' => $payment->id,
                'allocatable_type' => SaleInvoice::class,
                'allocatable_id' => $invoice->id,
                'amount' => $amount,
            ]);

            $this->cashbox->record(
                'in',
                $amount,
                'قبض من تاجر - فاتورة '.$invoice->number,
                Payment::class,
                $payment->id,
                $userId,
                $payment->payment_date->toDateString(),
            );

            $invoice->paid_amount = round((float) $invoice->paid_amount + $amount, 2);
            $invoice->save();
            $invoice->refreshPaymentStatus();

            return $payment;
        });
    }

    public function cancel(SaleInvoice $invoice, ?int $userId = null): SaleInvoice
    {
        if ($invoice->status !== 'posted') {
            throw new RuntimeException('يمكن إلغاء الفواتير المُرحّلة فقط.');
        }

        return DB::transaction(function () use ($invoice, $userId) {
            $invoice->load('items.allocations');

            foreach ($invoice->items as $item) {
                $this->fifo->restore($item->allocations);
                $item->allocations()->delete();
            }

            if ((float) $invoice->paid_amount > 0) {
                $this->cashbox->record(
                    'out',
                    (float) $invoice->paid_amount,
                    'عكس تحصيل فاتورة بيع '.$invoice->number,
                    SaleInvoice::class,
                    $invoice->id,
                    $userId,
                );
            }

            $invoice->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'paid_amount' => 0,
                'payment_status' => 'unpaid',
            ]);

            return $invoice->fresh(['items.product', 'customer', 'warehouse']);
        });
    }
}
