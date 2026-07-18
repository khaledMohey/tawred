<?php

namespace App\Domain\Inventory\Services;

use App\Models\InventoryBatch;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class FifoAllocator
{
    /**
     * Preview FIFO allocation without mutating stock.
     *
     * @return array{allocations: list<array<string, mixed>>, unit_price: float, unit_cost: float, line_total: float, line_cost: float, line_profit: float}
     */
    public function preview(int $productId, int $warehouseId, float $quantity): array
    {
        if ($quantity <= 0) {
            throw new RuntimeException('الكمية يجب أن تكون أكبر من صفر.');
        }

        $batches = $this->availableBatches($productId, $warehouseId);
        $needed = $quantity;
        $allocations = [];
        $lineTotal = 0.0;
        $lineCost = 0.0;

        foreach ($batches as $batch) {
            if ($needed <= 0) {
                break;
            }

            $take = min($needed, (float) $batch->quantity_remaining);
            $saleTotal = round($take * (float) $batch->sale_price, 2);
            $costTotal = round($take * (float) $batch->unit_cost, 2);

            $allocations[] = [
                'inventory_batch_id' => $batch->id,
                'batch_date' => $batch->batch_date?->toDateString(),
                'quantity' => $take,
                'unit_cost' => (float) $batch->unit_cost,
                'unit_price' => (float) $batch->sale_price,
                'cost_total' => $costTotal,
                'sale_total' => $saleTotal,
                'quantity_remaining' => (float) $batch->quantity_remaining,
            ];

            $lineTotal += $saleTotal;
            $lineCost += $costTotal;
            $needed -= $take;
        }

        if ($needed > 0.0001) {
            throw new RuntimeException('الكمية غير متوفرة في المخزن حسب نظام FIFO.');
        }

        $unitPrice = $quantity > 0 ? round($lineTotal / $quantity, 4) : 0;
        $unitCost = $quantity > 0 ? round($lineCost / $quantity, 4) : 0;

        return [
            'allocations' => $allocations,
            'unit_price' => $unitPrice,
            'unit_cost' => $unitCost,
            'line_total' => round($lineTotal, 2),
            'line_cost' => round($lineCost, 2),
            'line_profit' => round($lineTotal - $lineCost, 2),
        ];
    }

    /**
     * Allocate and deduct stock using FIFO with row locking.
     *
     * @return array{allocations: list<array<string, mixed>>, unit_price: float, unit_cost: float, line_total: float, line_cost: float, line_profit: float}
     */
    public function allocateAndDeduct(int $productId, int $warehouseId, float $quantity): array
    {
        return DB::transaction(function () use ($productId, $warehouseId, $quantity) {
            if ($quantity <= 0) {
                throw new RuntimeException('الكمية يجب أن تكون أكبر من صفر.');
            }

            $batches = InventoryBatch::query()
                ->where('product_id', $productId)
                ->where('warehouse_id', $warehouseId)
                ->where('is_active', true)
                ->where('quantity_remaining', '>', 0)
                ->orderBy('batch_date')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $needed = $quantity;
            $allocations = [];
            $lineTotal = 0.0;
            $lineCost = 0.0;

            foreach ($batches as $batch) {
                if ($needed <= 0) {
                    break;
                }

                $take = min($needed, (float) $batch->quantity_remaining);
                $saleTotal = round($take * (float) $batch->sale_price, 2);
                $costTotal = round($take * (float) $batch->unit_cost, 2);

                $batch->quantity_remaining = round((float) $batch->quantity_remaining - $take, 3);
                $batch->save();

                $allocations[] = [
                    'inventory_batch_id' => $batch->id,
                    'batch_date' => $batch->batch_date?->toDateString(),
                    'quantity' => $take,
                    'unit_cost' => (float) $batch->unit_cost,
                    'unit_price' => (float) $batch->sale_price,
                    'cost_total' => $costTotal,
                    'sale_total' => $saleTotal,
                ];

                $lineTotal += $saleTotal;
                $lineCost += $costTotal;
                $needed -= $take;
            }

            if ($needed > 0.0001) {
                throw new RuntimeException('الكمية غير متوفرة في المخزن حسب نظام FIFO.');
            }

            $unitPrice = $quantity > 0 ? round($lineTotal / $quantity, 4) : 0;
            $unitCost = $quantity > 0 ? round($lineCost / $quantity, 4) : 0;

            return [
                'allocations' => $allocations,
                'unit_price' => $unitPrice,
                'unit_cost' => $unitCost,
                'line_total' => round($lineTotal, 2),
                'line_cost' => round($lineCost, 2),
                'line_profit' => round($lineTotal - $lineCost, 2),
            ];
        });
    }

    /**
     * Restore deducted quantities (used on cancel).
     *
     * @param  Collection<int, array{inventory_batch_id:int, quantity:float|int|string}>|iterable  $allocations
     */
    public function restore(iterable $allocations): void
    {
        DB::transaction(function () use ($allocations) {
            foreach ($allocations as $allocation) {
                $batchId = (int) (is_array($allocation) ? $allocation['inventory_batch_id'] : $allocation->inventory_batch_id);
                $qty = (float) (is_array($allocation) ? $allocation['quantity'] : $allocation->quantity);

                $batch = InventoryBatch::query()->lockForUpdate()->findOrFail($batchId);
                $batch->quantity_remaining = round((float) $batch->quantity_remaining + $qty, 3);
                $batch->save();
            }
        });
    }

    protected function availableBatches(int $productId, int $warehouseId): Collection
    {
        return InventoryBatch::query()
            ->where('product_id', $productId)
            ->where('warehouse_id', $warehouseId)
            ->where('is_active', true)
            ->where('quantity_remaining', '>', 0)
            ->orderBy('batch_date')
            ->orderBy('id')
            ->get();
    }
}
