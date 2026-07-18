<?php

namespace App\Http\Controllers;

use App\Domain\Finance\Services\PartyPaymentService;
use App\Models\Payment;
use App\Models\PurchaseInvoice;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SupplierController extends Controller
{
    public function index(Request $request): Response
    {
        $suppliers = Supplier::query()
            ->when($request->search, fn ($q, $s) => $q->where('name', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%"))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Supplier $supplier) => [
                'id' => $supplier->id,
                'name' => $supplier->name,
                'phone' => $supplier->phone,
                'email' => $supplier->email,
                'is_active' => $supplier->is_active,
                'balance' => $supplier->balance(),
            ]);

        return Inertia::render('Suppliers/Index', [
            'suppliers' => $suppliers,
            'filters' => $request->only('search'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Suppliers/Form', ['supplier' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        Supplier::create($this->validated($request));

        return redirect()->route('suppliers.index')->with('success', 'تم إضافة المورد.');
    }

    public function show(Supplier $supplier): Response
    {
        $invoices = PurchaseInvoice::query()
            ->where('supplier_id', $supplier->id)
            ->orderByDesc('invoice_date')
            ->get();

        $payments = Payment::query()
            ->where('party_type', 'supplier')
            ->where('party_id', $supplier->id)
            ->orderByDesc('payment_date')
            ->get();

        $ledger = collect()
            ->merge($invoices->map(fn ($inv) => [
                'date' => $inv->invoice_date?->toDateString(),
                'type' => 'فاتورة شراء',
                'number' => $inv->number,
                'debit' => $inv->status === 'posted' ? (float) $inv->subtotal : 0,
                'credit' => 0,
                'status' => $inv->status,
            ]))
            ->merge($payments->map(fn ($pay) => [
                'date' => $pay->payment_date?->toDateString(),
                'type' => 'سند صرف',
                'number' => $pay->number,
                'debit' => 0,
                'credit' => (float) $pay->amount,
                'status' => 'posted',
            ]))
            ->sortBy('date')
            ->values();

        $running = (float) $supplier->opening_balance;
        $ledger = $ledger->map(function ($row) use (&$running) {
            $running += $row['debit'] - $row['credit'];
            $row['balance'] = round($running, 2);

            return $row;
        });

        return Inertia::render('Suppliers/Show', [
            'supplier' => array_merge($supplier->toArray(), ['balance' => $supplier->balance()]),
            'ledger' => $ledger,
            'openInvoices' => $invoices->where('status', 'posted')->whereIn('payment_status', ['unpaid', 'partial'])->values(),
        ]);
    }

    public function edit(Supplier $supplier): Response
    {
        return Inertia::render('Suppliers/Form', ['supplier' => $supplier]);
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $supplier->update($this->validated($request));

        return redirect()->route('suppliers.index')->with('success', 'تم تحديث المورد.');
    }

    public function pay(Request $request, Supplier $supplier, PartyPaymentService $payments): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'purchase_invoice_id' => ['nullable', 'exists:purchase_invoices,id'],
            'payment_date' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        try {
            $payments->paySupplier(
                $supplier,
                (float) $data['amount'],
                $data['purchase_invoice_id'] ?? null,
                $request->user()->id,
                $data['payment_date'],
                $data['notes'] ?? null,
            );
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'تم تسجيل سند الصرف.');
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'opening_balance' => ['nullable', 'numeric'],
            'is_active' => ['boolean'],
            'notes' => ['nullable', 'string'],
        ]) + [
            'opening_balance' => $request->input('opening_balance', 0),
            'is_active' => $request->boolean('is_active', true),
        ];
    }
}
