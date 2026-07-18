<?php

namespace App\Domain\Shared\Services;

use App\Models\CashboxTransaction;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CashboxService
{
    public function currentBalance(): float
    {
        $last = CashboxTransaction::query()->latest('id')->first();

        return $last ? (float) $last->balance_after : 0.0;
    }

    public function ensureOpeningBalance(float $amount = 0, ?int $userId = null): void
    {
        if (CashboxTransaction::query()->exists()) {
            return;
        }

        $this->record('opening', $amount, 'رصيد افتتاحي للخزنة', null, null, $userId, now()->toDateString());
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
        if (! in_array($type, ['opening', 'in', 'out'], true)) {
            throw new RuntimeException('نوع حركة الخزنة غير صالح.');
        }

        if ($amount < 0) {
            throw new RuntimeException('مبلغ حركة الخزنة غير صالح.');
        }

        return DB::transaction(function () use ($type, $amount, $description, $referenceType, $referenceId, $userId, $date) {
            $current = $this->currentBalance();

            $balanceAfter = match ($type) {
                'opening' => $amount,
                'in' => $current + $amount,
                'out' => $current - $amount,
            };

            if ($balanceAfter < -0.0001) {
                throw new RuntimeException('رصيد الخزنة غير كافٍ لإتمام العملية.');
            }

            return CashboxTransaction::create([
                'type' => $type,
                'amount' => $amount,
                'balance_after' => round($balanceAfter, 2),
                'transaction_date' => $date ?: now()->toDateString(),
                'description' => $description,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'created_by' => $userId,
            ]);
        });
    }

    public function reverseReference(string $referenceType, int $referenceId, ?int $userId = null): void
    {
        $movements = CashboxTransaction::query()
            ->where('reference_type', $referenceType)
            ->where('reference_id', $referenceId)
            ->orderBy('id')
            ->get();

        foreach ($movements as $movement) {
            if ($movement->type === 'in') {
                $this->record(
                    'out',
                    (float) $movement->amount,
                    'عكس: '.$movement->description,
                    $referenceType,
                    $referenceId,
                    $userId,
                );
            } elseif ($movement->type === 'out') {
                $this->record(
                    'in',
                    (float) $movement->amount,
                    'عكس: '.$movement->description,
                    $referenceType,
                    $referenceId,
                    $userId,
                );
            }
        }
    }
}
