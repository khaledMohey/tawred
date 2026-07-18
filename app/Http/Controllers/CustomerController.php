<?php

namespace App\Http\Controllers;

use App\Domain\Finance\Services\PartyPaymentService;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\SaleInvoice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    public function index(Request $request): Response
    {
        $customers = Customer::query()
            ->when($request->search, fn ($q, $s) => $q->where('name', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%"))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Customer $customer) => [
                'id' => $customer->id,
                'name' => $customer->name,
                'phone' => $customer->phone,
                'email' => $customer->email,
                'is_active' => $customer->is_active,
                'balance' => $customer->balance(),
            ]);

        return Inertia::render('Customers/Index', [
            'customers' => $customers,
            'filters' => $request->only('search'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Customers/Form', ['customer' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        Customer::create($this->validated($request));

        return redirect()->route('customers.index')->with('success', 'تم إضافة التاجر.');
    }

    public function show(Customer $customer): Response
    {
        $invoices = SaleInvoice::query()
            ->where('customer_id', $customer->id)
            ->orderByDesc('invoice_date')
            ->get();

        $payments = Payment::query()
            ->where('party_type', 'customer')
            ->where('party_id', $customer->id)
            ->orderByDesc('payment_date')
            ->get();

        $ledger = collect()
            ->merge($invoices->map(fn ($inv) => [
                'date' => $inv->invoice_date?->toDateString(),
                'type' => 'فاتورة بيع',
                'number' => $inv->number,
                'debit' => $inv->status === 'posted' ? (float) $inv->subtotal : 0,
                'credit' => 0,
                'status' => $inv->status,
            ]))
            ->merge($payments->map(fn ($pay) => [
                'date' => $pay->payment_date?->toDateString(),
                'type' => 'سند قبض',
                'number' => $pay->number,
                'debit' => 0,
                'credit' => (float) $pay->amount,
                'status' => 'posted',
            ]))
            ->sortBy('date')
            ->values();

        $running = (float) $customer->opening_balance;
        $ledger = $ledger->map(function ($row) use (&$running) {
            $running += $row['debit'] - $row['credit'];
            $row['balance'] = round($running, 2);

            return $row;
        });

        return Inertia::render('Customers/Show', [
            'customer' => array_merge($customer->toArray(), ['balance' => $customer->balance()]),
            'ledger' => $ledger,
            'openInvoices' => $invoices->where('status', 'posted')->whereIn('payment_status', ['unpaid', 'partial'])->values(),
        ]);
    }

    public function edit(Customer $customer): Response
    {
        return Inertia::render('Customers/Form', ['customer' => $customer]);
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $customer->update($this->validated($request));

        return redirect()->route('customers.index')->with('success', 'تم تحديث التاجر.');
    }

    public function receive(Request $request, Customer $customer, PartyPaymentService $payments): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'sale_invoice_id' => ['nullable', 'exists:sale_invoices,id'],
            'payment_date' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        try {
            $payments->receiveFromCustomer(
                $customer,
                (float) $data['amount'],
                $data['sale_invoice_id'] ?? null,
                $request->user()->id,
                $data['payment_date'],
                $data['notes'] ?? null,
            );
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'تم تسجيل سند القبض.');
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
