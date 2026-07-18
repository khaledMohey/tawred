<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaleBatchAllocation extends Model
{
    protected $fillable = [
        'sale_invoice_item_id',
        'inventory_batch_id',
        'quantity',
        'unit_cost',
        'unit_price',
        'cost_total',
        'sale_total',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'unit_cost' => 'decimal:4',
            'unit_price' => 'decimal:4',
            'cost_total' => 'decimal:2',
            'sale_total' => 'decimal:2',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(SaleInvoiceItem::class, 'sale_invoice_item_id');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(InventoryBatch::class, 'inventory_batch_id');
    }
}
