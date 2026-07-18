<?php

namespace App\Domain\Cashbox\Services;

use App\Models\CashboxTransaction;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CashboxService
{
    public function currentBalance(): float
    {
        $last = CashboxTransaction::query()->orderByDesc('id')->first();

        return $last ? (float) $last->balance_after : 0.0;
    }

    public function ensureOpening(float $amount = 0, ?int $userId = null): ?CashboxTransaction
    {
        if (CashboxTransaction::query()->exists()) {
            return null;
        }

        return $this->record('opening', $amount, 'رصيد افتتاحي للخزنة', null, null, $userId, now()->toDateString());
    }

    public function record(
        string $type,
        float $amount,
        string $description,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?int $userId = null,
        ?string $date = null,
    ): CashboxTransaction {
        return DB::transaction(function () use ($type, $amount, $description, $referenceType, $referenceId, $userId, $date) {
            if (! in_array($type, ['opening', 'in', 'out'], true)) {
                throw new RuntimeException('نوع حركة الخزنة غير صالح.');
            }

            if ($amount < 0) {
                throw new RuntimeException('مبلغ حركة الخزنة غير صالح.');
            }

            $current = $this->currentBalance();
            $balanceAfter = match ($type) {
                'opening' => $amount,
                'in' => $current + $amount,
                'out' => $current - $amount,
            };

            if ($balanceAfter < -0.0001) {
                throw new RuntimeException('رصيد الخزنة غير كافٍ لإتمام العملية.');
            }

            return CashboxTransaction::query()->create([
                'type' => $type,
                'amount' => round($amount, 2),
                'balance_after' => round($balanceAfter, 2),
                'transaction_date' => $date ?? now()->toDateString(),
                'description' => $description,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'created_by' => $userId,
            ]);
        });
    }

    public function reverseReference(string $referenceType, int $referenceId, string $description, ?int $userId = null): void
    {
        $originals = CashboxTransaction::query()
            ->where('reference_type', $referenceType)
            ->where('reference_id', $referenceId)
            ->orderBy('id')
            ->get();

        foreach ($originals as $tx) {
            if ($tx->type === 'opening') {
                continue;
            }

            $reverseType = $tx->type === 'in' ? 'out' : 'in';
            $this->record(
                $reverseType,
                (float) $tx->amount,
                $description,
                $referenceType,
                $referenceId,
                $userId,
            );
        }
    }
}
