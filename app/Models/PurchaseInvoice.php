<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseInvoice extends Model
{
    protected $fillable = [
        'number',
        'supplier_id',
        'warehouse_id',
        'invoice_date',
        'due_date',
        'status',
        'payment_status',
        'subtotal',
        'paid_amount',
        'notes',
        'created_by',
        'posted_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'due_date' => 'date',
            'subtotal' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'posted_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseInvoiceItem::class);
    }

    public function remainingAmount(): float
    {
        return max(0, (float) $this->subtotal - (float) $this->paid_amount);
    }

    public function refreshPaymentStatus(): void
    {
        $paid = (float) $this->paid_amount;
        $total = (float) $this->subtotal;

        if ($paid <= 0) {
            $this->payment_status = 'unpaid';
        } elseif ($paid + 0.0001 >= $total) {
            $this->payment_status = 'paid';
        } else {
            $this->payment_status = 'partial';
        }

        $this->save();
    }
}
