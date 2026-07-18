<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SaleInvoice extends Model
{
    protected $fillable = [
        'number',
        'customer_id',
        'warehouse_id',
        'invoice_date',
        'due_date',
        'status',
        'payment_status',
        'subtotal',
        'cost_total',
        'profit_total',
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
            'cost_total' => 'decimal:2',
            'profit_total' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'posted_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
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
        return $this->hasMany(SaleInvoiceItem::class);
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
