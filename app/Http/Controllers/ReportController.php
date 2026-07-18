<?php

namespace App\Http\Controllers;

use App\Domain\Shared\Services\CashboxService;
use App\Models\CashboxTransaction;
use App\Models\Customer;
use App\Models\InventoryBatch;
use App\Models\Product;
use App\Models\PurchaseInvoice;
use App\Models\SaleInvoice;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Reports/Index');
    }

    public function inventory(Request $request): Response|StreamedResponse
    {
        $rows = InventoryBatch::query()
            ->with(['product:id,name,sku,unit', 'warehouse:id,name'])
            ->where('is_active', true)
            ->where('quantity_remaining', '>', 0)
            ->orderBy('batch_date')
            ->get()
            ->map(fn ($b) => [
                'product' => $b->product?->name,
                'sku' => $b->product?->sku,
                'warehouse' => $b->warehouse?->name,
                'batch_date' => $b->batch_date?->toDateString(),
                'quantity' => (float) $b->quantity_remaining,
                'unit_cost' => (float) $b->unit_cost,
                'sale_price' => (float) $b->sale_price,
                'purchase_value' => round((float) $b->quantity_remaining * (float) $b->unit_cost, 2),
                'sale_value' => round((float) $b->quantity_remaining * (float) $b->sale_price, 2),
            ]);

        if ($request->get('export') === 'csv') {
            return $this->csv('inventory-report.csv', ['المنتج', 'الكود', 'المخزن', 'تاريخ الدفعة', 'الكمية', 'تكلفة', 'بيع', 'قيمة شراء', 'قيمة بيع'], $rows->map(fn ($r) => array_values($r))->all());
        }

        return Inertia::render('Reports/Inventory', ['rows' => $rows]);
    }

    public function purchases(Request $request): Response|StreamedResponse
    {
        $rows = PurchaseInvoice::query()
            ->with('supplier:id,name')
            ->where('status', 'posted')
            ->when($request->from, fn ($q, $from) => $q->whereDate('invoice_date', '>=', $from))
            ->when($request->to, fn ($q, $to) => $q->whereDate('invoice_date', '<=', $to))
            ->orderBy('invoice_date')
            ->get();

        if ($request->get('export') === 'csv') {
            return $this->csv('purchases-report.csv', ['الرقم', 'التاريخ', 'المورد', 'الإجمالي', 'المدفوع', 'حالة الدفع'], $rows->map(fn ($r) => [
                $r->number, $r->invoice_date?->toDateString(), $r->supplier?->name, $r->subtotal, $r->paid_amount, $r->payment_status,
            ])->all());
        }

        return Inertia::render('Reports/Purchases', [
            'rows' => $rows,
            'filters' => $request->only('from', 'to'),
            'total' => round((float) $rows->sum('subtotal'), 2),
        ]);
    }

    public function sales(Request $request): Response|StreamedResponse
    {
        $rows = SaleInvoice::query()
            ->with('customer:id,name')
            ->where('status', 'posted')
            ->when($request->from, fn ($q, $from) => $q->whereDate('invoice_date', '>=', $from))
            ->when($request->to, fn ($q, $to) => $q->whereDate('invoice_date', '<=', $to))
            ->orderBy('invoice_date')
            ->get();

        if ($request->get('export') === 'csv') {
            return $this->csv('sales-report.csv', ['الرقم', 'التاريخ', 'التاجر', 'المبيعات', 'التكلفة', 'الربح', 'المحصل'], $rows->map(fn ($r) => [
                $r->number, $r->invoice_date?->toDateString(), $r->customer?->name, $r->subtotal, $r->cost_total, $r->profit_total, $r->paid_amount,
            ])->all());
        }

        return Inertia::render('Reports/Sales', [
            'rows' => $rows,
            'filters' => $request->only('from', 'to'),
            'totals' => [
                'sales' => round((float) $rows->sum('subtotal'), 2),
                'cost' => round((float) $rows->sum('cost_total'), 2),
                'profit' => round((float) $rows->sum('profit_total'), 2),
            ],
        ]);
    }

    public function suppliers(): Response|StreamedResponse
    {
        $rows = Supplier::query()->orderBy('name')->get()->map(fn (Supplier $s) => [
            'name' => $s->name,
            'phone' => $s->phone,
            'balance' => $s->balance(),
        ]);

        if (request('export') === 'csv') {
            return $this->csv('suppliers-balances.csv', ['المورد', 'الهاتف', 'الرصيد'], $rows->map(fn ($r) => array_values($r))->all());
        }

        return Inertia::render('Reports/SupplierBalances', ['rows' => $rows]);
    }

    public function customers(): Response|StreamedResponse
    {
        $rows = Customer::query()->orderBy('name')->get()->map(fn (Customer $c) => [
            'name' => $c->name,
            'phone' => $c->phone,
            'balance' => $c->balance(),
        ]);

        if (request('export') === 'csv') {
            return $this->csv('customers-balances.csv', ['التاجر', 'الهاتف', 'الرصيد'], $rows->map(fn ($r) => array_values($r))->all());
        }

        return Inertia::render('Reports/CustomerBalances', ['rows' => $rows]);
    }

    public function cashbox(Request $request, CashboxService $cashbox): Response|StreamedResponse
    {
        $rows = CashboxTransaction::query()
            ->when($request->from, fn ($q, $from) => $q->whereDate('transaction_date', '>=', $from))
            ->when($request->to, fn ($q, $to) => $q->whereDate('transaction_date', '<=', $to))
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get();

        if ($request->get('export') === 'csv') {
            return $this->csv('cashbox-report.csv', ['التاريخ', 'النوع', 'المبلغ', 'الرصيد بعد', 'الوصف'], $rows->map(fn ($r) => [
                $r->transaction_date?->toDateString(), $r->type, $r->amount, $r->balance_after, $r->description,
            ])->all());
        }

        return Inertia::render('Reports/Cashbox', [
            'rows' => $rows,
            'balance' => $cashbox->currentBalance(),
            'filters' => $request->only('from', 'to'),
        ]);
    }

    protected function csv(string $filename, array $headers, array $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
