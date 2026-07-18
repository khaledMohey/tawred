<?php

namespace App\Http\Controllers;

use App\Models\InventoryBatch;
use App\Models\Product;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InventoryController extends Controller
{
    public function index(Request $request): Response
    {
        $warehouseId = $request->integer('warehouse_id') ?: null;

        $cards = Product::query()
            ->where('is_active', true)
            ->when($request->search, function ($q, $search) {
                $q->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->get()
            ->map(function (Product $product) use ($warehouseId) {
                $batches = InventoryBatch::query()
                    ->with('warehouse:id,name')
                    ->where('product_id', $product->id)
                    ->where('is_active', true)
                    ->where('quantity_remaining', '>', 0)
                    ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId))
                    ->orderBy('batch_date')
                    ->orderBy('id')
                    ->get();

                $qty = (float) $batches->sum('quantity_remaining');
                $costValue = $batches->sum(fn ($b) => (float) $b->quantity_remaining * (float) $b->unit_cost);
                $saleValue = $batches->sum(fn ($b) => (float) $b->quantity_remaining * (float) $b->sale_price);

                return [
                    'id' => $product->id,
                    'sku' => $product->sku,
                    'name' => $product->name,
                    'unit' => $product->unit,
                    'quantity' => round($qty, 3),
                    'purchase_value' => round($costValue, 2),
                    'sale_value' => round($saleValue, 2),
                    'expected_profit' => round($saleValue - $costValue, 2),
                    'batches' => $batches->map(fn ($b) => [
                        'id' => $b->id,
                        'batch_date' => $b->batch_date?->toDateString(),
                        'warehouse' => $b->warehouse?->name,
                        'quantity_remaining' => (float) $b->quantity_remaining,
                        'unit_cost' => (float) $b->unit_cost,
                        'sale_price' => (float) $b->sale_price,
                        'purchase_value' => round((float) $b->quantity_remaining * (float) $b->unit_cost, 2),
                        'sale_value' => round((float) $b->quantity_remaining * (float) $b->sale_price, 2),
                    ]),
                ];
            })
            ->filter(fn ($card) => $card['quantity'] > 0 || $request->boolean('show_empty'))
            ->values();

        $totals = [
            'quantity' => round($cards->sum('quantity'), 3),
            'purchase_value' => round($cards->sum('purchase_value'), 2),
            'sale_value' => round($cards->sum('sale_value'), 2),
            'expected_profit' => round($cards->sum('expected_profit'), 2),
        ];

        return Inertia::render('Inventory/Index', [
            'cards' => $cards,
            'totals' => $totals,
            'warehouses' => Warehouse::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'filters' => [
                'search' => $request->search,
                'warehouse_id' => $warehouseId,
                'show_empty' => $request->boolean('show_empty'),
            ],
        ]);
    }
}
