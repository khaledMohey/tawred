<?php

namespace App\Http\Controllers;

use App\Domain\Sales\Services\SaleService;
use App\Models\Customer;
use App\Models\Product;
use App\Models\SaleInvoice;
use App\Models\Warehouse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SaleInvoiceController extends Controller
{
    public function index(Request $request): Response
    {
        $invoices = SaleInvoice::query()
            ->with(['customer:id,name', 'warehouse:id,name'])
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->when($request->search, fn ($q, $search) => $q->where('number', 'like', "%{$search}%"))
            ->latest('invoice_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Sales/Index', [
            'invoices' => $invoices,
            'filters' => $request->only('search', 'status'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Sales/Form', [
            'invoice' => null,
            'customers' => Customer::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'warehouses' => Warehouse::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'is_default']),
            'products' => Product::query()->where('is_active', true)->orderBy('name')->get()->map(fn (Product $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'sku' => $p->sku,
                'unit' => $p->unit,
                'available_quantity' => $p->availableQuantity(),
            ]),
        ]);
    }

    public function preview(Request $request, SaleService $service): JsonResponse
    {
        $data = $request->validate([
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
        ]);

        try {
            $preview = $service->previewItems((int) $data['warehouse_id'], $data['items']);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['items' => $preview]);
    }

    public function store(Request $request, SaleService $service): RedirectResponse
    {
        $data = $this->validated($request);

        try {
            $invoice = $service->create($data, $request->user()->id);
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('sales.show', $invoice)->with('success', 'تم حفظ فاتورة البيع.');
    }

    public function show(SaleInvoice $sale): Response
    {
        $sale->load(['customer', 'warehouse', 'items.product', 'items.allocations.batch', 'creator:id,name']);

        return Inertia::render('Sales/Show', [
            'invoice' => $sale,
        ]);
    }

    public function post(Request $request, SaleInvoice $sale, SaleService $service): RedirectResponse
    {
        $data = $request->validate([
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            $service->post($sale, (float) ($data['paid_amount'] ?? 0), $request->user()->id);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'تم ترحيل فاتورة البيع بنظام FIFO.');
    }

    public function pay(Request $request, SaleInvoice $sale, SaleService $service): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'payment_date' => ['nullable', 'date'],
        ]);

        try {
            $service->registerPayment($sale, (float) $data['amount'], $request->user()->id, $data['payment_date'] ?? null);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'تم تسجيل التحصيل.');
    }

    public function cancel(Request $request, SaleInvoice $sale, SaleService $service): RedirectResponse
    {
        try {
            $service->cancel($sale, $request->user()->id);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'تم إلغاء الفاتورة واسترجاع المخزون.');
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'invoice_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:invoice_date'],
            'notes' => ['nullable', 'string'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'post' => ['boolean'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
        ]);

        $data['post'] = $request->boolean('post');
        $data['paid_amount'] = (float) ($data['paid_amount'] ?? 0);

        return $data;
    }
}
