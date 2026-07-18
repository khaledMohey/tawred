<?php

namespace App\Domain\Purchases\Services;

use App\Domain\Shared\Services\CashboxService;
use App\Domain\Shared\Services\DocumentNumberGenerator;
use App\Models\InventoryBatch;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseInvoiceItem;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PurchaseService
{
    public function __construct(
        protected DocumentNumberGenerator $numbers,
        protected CashboxService $cashbox,
    ) {}

    public function create(array $data, int $userId): PurchaseInvoice
    {
        return DB::transaction(function () use ($data, $userId) {
            $items = $data['items'] ?? [];
            if (count($items) === 0) {
                throw new RuntimeException('يجب إضافة بنود للفاتورة.');
            }

            $subtotal = 0.0;
            foreach ($items as $item) {
                $subtotal += round((float) $item['quantity'] * (float) $item['unit_cost'], 2);
            }

            $paidAmount = (float) ($data['paid_amount'] ?? 0);
            if ($paidAmount < 0 || $paidAmount - $subtotal > 0.0001) {
                throw new RuntimeException('المبلغ المدفوع غير صالح.');
            }

            $invoice = PurchaseInvoice::create([
                'number' => $this->numbers->next('PUR', 'purchase_invoices'),
                'supplier_id' => $data['supplier_id'],
                'warehouse_id' => $data['warehouse_id'],
                'invoice_date' => $data['invoice_date'],
                'due_date' => $data['due_date'] ?? null,
                'status' => 'draft',
                'payment_status' => 'unpaid',
                'subtotal' => round($subtotal, 2),
                'paid_amount' => 0,
                'notes' => $data['notes'] ?? null,
                'created_by' => $userId,
            ]);

            foreach ($items as $item) {
                $qty = (float) $item['quantity'];
                $cost = (float) $item['unit_cost'];
                $sale = (float) $item['sale_price'];

                if ($qty <= 0 || $cost < 0 || $sale < 0) {
                    throw new RuntimeException('بيانات بند الشراء غير صالحة.');
                }

                PurchaseInvoiceItem::create([
                    'purchase_invoice_id' => $invoice->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $qty,
                    'unit_cost' => $cost,
                    'sale_price' => $sale,
                    'line_total' => round($qty * $cost, 2),
                ]);
            }

            if (! empty($data['post'])) {
                $this->post($invoice, $paidAmount, $userId);
            } elseif ($paidAmount > 0) {
                // Keep intended paid amount only after posting.
                $invoice->update(['notes' => trim(($invoice->notes ?? '')."\nمدفوع عند الإنشاء: {$paidAmount}")]);
            }

            return $invoice->fresh(['items.product', 'supplier', 'warehouse']);
        });
    }

    public function updateDraft(PurchaseInvoice $invoice, array $data): PurchaseInvoice
    {
        if ($invoice->status !== 'draft') {
            throw new RuntimeException('لا يمكن تعديل فاتورة مُرحّلة.');
        }

        return DB::transaction(function () use ($invoice, $data) {
            $items = $data['items'] ?? [];
            if (count($items) === 0) {
                throw new RuntimeException('يجب إضافة بنود للفاتورة.');
            }

            $subtotal = 0.0;
            foreach ($items as $item) {
                $subtotal += round((float) $item['quantity'] * (float) $item['unit_cost'], 2);
            }

            $invoice->update([
                'supplier_id' => $data['supplier_id'],
                'warehouse_id' => $data['warehouse_id'],
                'invoice_date' => $data['invoice_date'],
                'due_date' => $data['due_date'] ?? null,
                'subtotal' => round($subtotal, 2),
                'notes' => $data['notes'] ?? null,
            ]);

            $invoice->items()->delete();

            foreach ($items as $item) {
                PurchaseInvoiceItem::create([
                    'purchase_invoice_id' => $invoice->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit_cost' => $item['unit_cost'],
                    'sale_price' => $item['sale_price'],
                    'line_total' => round((float) $item['quantity'] * (float) $item['unit_cost'], 2),
                ]);
            }

            return $invoice->fresh(['items.product', 'supplier', 'warehouse']);
        });
    }

    public function post(PurchaseInvoice $invoice, float $paidAmount = 0, ?int $userId = null): PurchaseInvoice
    {
        if ($invoice->status !== 'draft') {
            throw new RuntimeException('الفاتورة ليست مسودة.');
        }

        return DB::transaction(function () use ($invoice, $paidAmount, $userId) {
            $invoice->load('items');

            if ($invoice->items->isEmpty()) {
                throw new RuntimeException('لا يمكن ترحيل فاتورة بدون بنود.');
            }

            if ($paidAmount < 0 || $paidAmount - (float) $invoice->subtotal > 0.0001) {
                throw new RuntimeException('المبلغ المدفوع غير صالح.');
            }

            foreach ($invoice->items as $item) {
                InventoryBatch::create([
                    'product_id' => $item->product_id,
                    'warehouse_id' => $invoice->warehouse_id,
                    'purchase_invoice_item_id' => $item->id,
                    'batch_date' => $invoice->invoice_date,
                    'quantity' => $item->quantity,
                    'quantity_remaining' => $item->quantity,
                    'unit_cost' => $item->unit_cost,
                    'sale_price' => $item->sale_price,
                    'is_active' => true,
                ]);
            }

            $invoice->update([
                'status' => 'posted',
                'posted_at' => now(),
                'paid_amount' => 0,
            ]);

            if ($paidAmount > 0) {
                $this->registerPayment($invoice, $paidAmount, $userId, $invoice->invoice_date->toDateString());
            } else {
                $invoice->refreshPaymentStatus();
            }

            return $invoice->fresh(['items.product', 'supplier', 'warehouse']);
        });
    }

    public function registerPayment(PurchaseInvoice $invoice, float $amount, ?int $userId = null, ?string $date = null): Payment
    {
        if ($invoice->status !== 'posted') {
            throw new RuntimeException('يمكن الدفع فقط على فاتورة مُرحّلة.');
        }

        if ($amount <= 0) {
            throw new RuntimeException('مبلغ الدفع غير صالح.');
        }

        $remaining = $invoice->remainingAmount();
        if ($amount - $remaining > 0.0001) {
            throw new RuntimeException('المبلغ أكبر من المتبقي على الفاتورة.');
        }

        return DB::transaction(function () use ($invoice, $amount, $userId, $date) {
            $payment = Payment::create([
                'number' => $this->numbers->next('PAY', 'payments'),
                'direction' => 'out',
                'party_type' => 'supplier',
                'party_id' => $invoice->supplier_id,
                'amount' => $amount,
                'payment_date' => $date ?: now()->toDateString(),
                'method' => 'cash',
                'reference_type' => PurchaseInvoice::class,
                'reference_id' => $invoice->id,
                'notes' => 'دفع فاتورة شراء '.$invoice->number,
                'created_by' => $userId,
            ]);

            PaymentAllocation::create([
                'payment_id' => $payment->id,
                'allocatable_type' => PurchaseInvoice::class,
                'allocatable_id' => $invoice->id,
                'amount' => $amount,
            ]);

            $this->cashbox->record(
                'out',
                $amount,
                'صرف لمورد - فاتورة '.$invoice->number,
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

    public function cancel(PurchaseInvoice $invoice, ?int $userId = null): PurchaseInvoice
    {
        if ($invoice->status !== 'posted') {
            throw new RuntimeException('يمكن إلغاء الفواتير المُرحّلة فقط.');
        }

        return DB::transaction(function () use ($invoice, $userId) {
            $invoice->load('items.batch');

            foreach ($invoice->items as $item) {
                $batch = $item->batch;
                if (! $batch) {
                    continue;
                }

                if ((float) $batch->quantity_remaining + 0.0001 < (float) $batch->quantity) {
                    throw new RuntimeException('لا يمكن الإلغاء لأن جزءًا من دفعة المخزن قد تم بيعه.');
                }

                $batch->update([
                    'quantity_remaining' => 0,
                    'is_active' => false,
                ]);
            }

            if ((float) $invoice->paid_amount > 0) {
                $this->cashbox->record(
                    'in',
                    (float) $invoice->paid_amount,
                    'عكس مدفوعات فاتورة شراء '.$invoice->number,
                    PurchaseInvoice::class,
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

            return $invoice->fresh(['items.product', 'supplier', 'warehouse']);
        });
    }
}
