<?php

namespace App\Domain\Finance\Services;

use App\Domain\Shared\Services\CashboxService;
use App\Domain\Shared\Services\DocumentNumberGenerator;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\PurchaseInvoice;
use App\Models\SaleInvoice;
use App\Models\Supplier;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PartyPaymentService
{
    public function __construct(
        protected DocumentNumberGenerator $numbers,
        protected CashboxService $cashbox,
    ) {}

    public function paySupplier(Supplier $supplier, float $amount, ?int $invoiceId = null, ?int $userId = null, ?string $date = null, ?string $notes = null): Payment
    {
        if ($amount <= 0) {
            throw new RuntimeException('مبلغ الصرف غير صالح.');
        }

        return DB::transaction(function () use ($supplier, $amount, $invoiceId, $userId, $date, $notes) {
            $payment = Payment::create([
                'number' => $this->numbers->next('PAY', 'payments'),
                'direction' => 'out',
                'party_type' => 'supplier',
                'party_id' => $supplier->id,
                'amount' => $amount,
                'payment_date' => $date ?: now()->toDateString(),
                'method' => 'cash',
                'reference_type' => $invoiceId ? PurchaseInvoice::class : null,
                'reference_id' => $invoiceId,
                'notes' => $notes ?? 'سند صرف لمورد '.$supplier->name,
                'created_by' => $userId,
            ]);

            if ($invoiceId) {
                $invoice = PurchaseInvoice::query()
                    ->where('supplier_id', $supplier->id)
                    ->where('status', 'posted')
                    ->findOrFail($invoiceId);

                if ($amount - $invoice->remainingAmount() > 0.0001) {
                    throw new RuntimeException('المبلغ أكبر من المتبقي على الفاتورة.');
                }

                PaymentAllocation::create([
                    'payment_id' => $payment->id,
                    'allocatable_type' => PurchaseInvoice::class,
                    'allocatable_id' => $invoice->id,
                    'amount' => $amount,
                ]);

                $invoice->paid_amount = round((float) $invoice->paid_amount + $amount, 2);
                $invoice->save();
                $invoice->refreshPaymentStatus();
            }

            $this->cashbox->record(
                'out',
                $amount,
                'سند صرف - '.$supplier->name,
                Payment::class,
                $payment->id,
                $userId,
                $payment->payment_date->toDateString(),
            );

            return $payment;
        });
    }

    public function receiveFromCustomer(Customer $customer, float $amount, ?int $invoiceId = null, ?int $userId = null, ?string $date = null, ?string $notes = null): Payment
    {
        if ($amount <= 0) {
            throw new RuntimeException('مبلغ القبض غير صالح.');
        }

        return DB::transaction(function () use ($customer, $amount, $invoiceId, $userId, $date, $notes) {
            $payment = Payment::create([
                'number' => $this->numbers->next('REC', 'payments'),
                'direction' => 'in',
                'party_type' => 'customer',
                'party_id' => $customer->id,
                'amount' => $amount,
                'payment_date' => $date ?: now()->toDateString(),
                'method' => 'cash',
                'reference_type' => $invoiceId ? SaleInvoice::class : null,
                'reference_id' => $invoiceId,
                'notes' => $notes ?? 'سند قبض من تاجر '.$customer->name,
                'created_by' => $userId,
            ]);

            if ($invoiceId) {
                $invoice = SaleInvoice::query()
                    ->where('customer_id', $customer->id)
                    ->where('status', 'posted')
                    ->findOrFail($invoiceId);

                if ($amount - $invoice->remainingAmount() > 0.0001) {
                    throw new RuntimeException('المبلغ أكبر من المتبقي على الفاتورة.');
                }

                PaymentAllocation::create([
                    'payment_id' => $payment->id,
                    'allocatable_type' => SaleInvoice::class,
                    'allocatable_id' => $invoice->id,
                    'amount' => $amount,
                ]);

                $invoice->paid_amount = round((float) $invoice->paid_amount + $amount, 2);
                $invoice->save();
                $invoice->refreshPaymentStatus();
            }

            $this->cashbox->record(
                'in',
                $amount,
                'سند قبض - '.$customer->name,
                Payment::class,
                $payment->id,
                $userId,
                $payment->payment_date->toDateString(),
            );

            return $payment;
        });
    }
}
