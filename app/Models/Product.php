<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'sku',
        'name',
        'unit',
        'min_stock',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'min_stock' => 'decimal:3',
            'is_active' => 'boolean',
        ];
    }

    public function batches(): HasMany
    {
        return $this->hasMany(InventoryBatch::class);
    }

    public function availableQuantity(?int $warehouseId = null): float
    {
        $query = $this->batches()->where('quantity_remaining', '>', 0)->where('is_active', true);

        if ($warehouseId) {
            $query->where('warehouse_id', $warehouseId);
        }

        return (float) $query->sum('quantity_remaining');
    }
}
