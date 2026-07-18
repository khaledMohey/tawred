<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\InventoryBatch;
use App\Models\Product;
use App\Models\PurchaseInvoice;
use App\Models\SaleInvoice;
use App\Models\Supplier;
use App\Domain\Shared\Services\CashboxService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, CashboxService $cashbox): Response
    {
        $today = now()->toDateString();
        $monthStart = now()->startOfMonth()->toDateString();

        $salesMonth = SaleInvoice::query()
            ->where('status', 'posted')
            ->whereDate('invoice_date', '>=', $monthStart)
            ->get(['subtotal', 'cost_total', 'profit_total']);

        $purchasesMonth = PurchaseInvoice::query()
            ->where('status', 'posted')
            ->whereDate('invoice_date', '>=', $monthStart)
            ->sum('subtotal');

        $lowStock = Product::query()
            ->where('is_active', true)
            ->get()
            ->map(function (Product $product) {
                $qty = $product->availableQuantity();

                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'quantity' => $qty,
                    'min_stock' => (float) $product->min_stock,
                ];
            })
            ->filter(fn ($row) => $row['quantity'] <= $row['min_stock'])
            ->values()
            ->take(10);

        $inventoryValue = InventoryBatch::query()
            ->where('quantity_remaining', '>', 0)
            ->where('is_active', true)
            ->get(['quantity_remaining', 'unit_cost', 'sale_price'])
            ->reduce(function ($carry, $batch) {
                $qty = (float) $batch->quantity_remaining;
                $carry['cost'] += $qty * (float) $batch->unit_cost;
                $carry['sale'] += $qty * (float) $batch->sale_price;

                return $carry;
            }, ['cost' => 0.0, 'sale' => 0.0]);

        $supplierDebt = Supplier::query()->where('is_active', true)->get()->sum(fn (Supplier $s) => max(0, $s->balance()));
        $customerDebt = Customer::query()->where('is_active', true)->get()->sum(fn (Customer $c) => max(0, $c->balance()));

        $duePurchases = PurchaseInvoice::query()
            ->with('supplier:id,name')
            ->where('status', 'posted')
            ->whereIn('payment_status', ['unpaid', 'partial'])
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<=', now()->addDays(7)->toDateString())
            ->orderBy('due_date')
            ->limit(8)
            ->get();

        $dueSales = SaleInvoice::query()
            ->with('customer:id,name')
            ->where('status', 'posted')
            ->whereIn('payment_status', ['unpaid', 'partial'])
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<=', now()->addDays(7)->toDateString())
            ->orderBy('due_date')
            ->limit(8)
            ->get();

        return Inertia::render('Dashboard', [
            'stats' => [
                'sales_month' => round((float) $salesMonth->sum('subtotal'), 2),
                'purchases_month' => round((float) $purchasesMonth, 2),
                'profit_month' => round((float) $salesMonth->sum('profit_total'), 2),
                'cashbox_balance' => $cashbox->currentBalance(),
                'supplier_debt' => round($supplierDebt, 2),
                'customer_debt' => round($customerDebt, 2),
                'inventory_cost_value' => round($inventoryValue['cost'], 2),
                'inventory_sale_value' => round($inventoryValue['sale'], 2),
                'today_sales' => round((float) SaleInvoice::query()->where('status', 'posted')->whereDate('invoice_date', $today)->sum('subtotal'), 2),
            ],
            'lowStock' => $lowStock,
            'duePurchases' => $duePurchases,
            'dueSales' => $dueSales,
        ]);
    }
}
