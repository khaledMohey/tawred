<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $fillable = [
        'name',
        'phone',
        'email',
        'address',
        'opening_balance',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'opening_balance' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function saleInvoices(): HasMany
    {
        return $this->hasMany(SaleInvoice::class);
    }

    public function balance(): float
    {
        $sales = (float) $this->saleInvoices()
            ->where('status', 'posted')
            ->sum('subtotal');

        $receipts = (float) Payment::query()
            ->where('party_type', 'customer')
            ->where('party_id', $this->id)
            ->where('direction', 'in')
            ->sum('amount');

        return (float) $this->opening_balance + $sales - $receipts;
    }
}
