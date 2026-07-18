<?php

namespace App\Http\Controllers;

use App\Domain\Purchases\Services\PurchaseService;
use App\Models\Product;
use App\Models\PurchaseInvoice;
use App\Models\Supplier;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PurchaseInvoiceController extends Controller
{
    public function index(Request $request): Response
    {
        $invoices = PurchaseInvoice::query()
            ->with(['supplier:id,name', 'warehouse:id,name'])
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->when($request->search, fn ($q, $search) => $q->where('number', 'like', "%{$search}%"))
            ->latest('invoice_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Purchases/Index', [
            'invoices' => $invoices,
            'filters' => $request->only('search', 'status'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Purchases/Form', [
            'invoice' => null,
            'suppliers' => Supplier::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'warehouses' => Warehouse::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'is_default']),
            'products' => Product::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'sku', 'unit']),
        ]);
    }

    public function store(Request $request, PurchaseService $service): RedirectResponse
    {
        $data = $this->validated($request);

        try {
            $invoice = $service->create($data, $request->user()->id);
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('purchases.show', $invoice)->with('success', 'تم حفظ فاتورة الشراء.');
    }

    public function show(PurchaseInvoice $purchase): Response
    {
        $purchase->load(['supplier', 'warehouse', 'items.product', 'creator:id,name']);

        return Inertia::render('Purchases/Show', [
            'invoice' => $purchase,
        ]);
    }

    public function edit(PurchaseInvoice $purchase): Response|RedirectResponse
    {
        if ($purchase->status !== 'draft') {
            return redirect()->route('purchases.show', $purchase)->with('error', 'لا يمكن تعديل فاتورة مُرحّلة.');
        }

        $purchase->load('items');

        return Inertia::render('Purchases/Form', [
            'invoice' => $purchase,
            'suppliers' => Supplier::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'warehouses' => Warehouse::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'is_default']),
            'products' => Product::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'sku', 'unit']),
        ]);
    }

    public function update(Request $request, PurchaseInvoice $purchase, PurchaseService $service): RedirectResponse
    {
        $data = $this->validated($request);

        try {
            $service->updateDraft($purchase, $data);
            if ($request->boolean('post')) {
                $service->post($purchase->fresh('items'), (float) ($data['paid_amount'] ?? 0), $request->user()->id);
            }
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('purchases.show', $purchase)->with('success', 'تم تحديث فاتورة الشراء.');
    }

    public function post(Request $request, PurchaseInvoice $purchase, PurchaseService $service): RedirectResponse
    {
        $data = $request->validate([
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            $service->post($purchase, (float) ($data['paid_amount'] ?? 0), $request->user()->id);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'تم ترحيل فاتورة الشراء.');
    }

    public function pay(Request $request, PurchaseInvoice $purchase, PurchaseService $service): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'payment_date' => ['nullable', 'date'],
        ]);

        try {
            $service->registerPayment($purchase, (float) $data['amount'], $request->user()->id, $data['payment_date'] ?? null);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'تم تسجيل الدفعة.');
    }

    public function cancel(Request $request, PurchaseInvoice $purchase, PurchaseService $service): RedirectResponse
    {
        try {
            $service->cancel($purchase, $request->user()->id);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'تم إلغاء الفاتورة وعكس حركتها.');
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'invoice_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:invoice_date'],
            'notes' => ['nullable', 'string'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'post' => ['boolean'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0'],
            'items.*.sale_price' => ['required', 'numeric', 'min:0'],
        ]);

        $data['post'] = $request->boolean('post');
        $data['paid_amount'] = (float) ($data['paid_amount'] ?? 0);

        return $data;
    }
}
