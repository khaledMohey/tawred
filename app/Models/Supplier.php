<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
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

    public function purchaseInvoices(): HasMany
    {
        return $this->hasMany(PurchaseInvoice::class);
    }

    public function balance(): float
    {
        $purchases = (float) $this->purchaseInvoices()
            ->where('status', 'posted')
            ->sum('subtotal');

        $payments = (float) Payment::query()
            ->where('party_type', 'supplier')
            ->where('party_id', $this->id)
            ->where('direction', 'out')
            ->sum('amount');

        return (float) $this->opening_balance + $purchases - $payments;
    }
}
