<?php

namespace App\Http\Controllers;

use App\Domain\Shared\Services\CashboxService;
use App\Models\CashboxTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CashboxController extends Controller
{
    public function index(Request $request, CashboxService $cashbox): Response
    {
        $cashbox->ensureOpeningBalance(0, $request->user()->id);

        $transactions = CashboxTransaction::query()
            ->with('creator:id,name')
            ->when($request->type, fn ($q, $type) => $q->where('type', $type))
            ->when($request->from, fn ($q, $from) => $q->whereDate('transaction_date', '>=', $from))
            ->when($request->to, fn ($q, $to) => $q->whereDate('transaction_date', '<=', $to))
            ->latest('transaction_date')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $in = (float) CashboxTransaction::query()->whereIn('type', ['in', 'opening'])->sum('amount');
        $out = (float) CashboxTransaction::query()->where('type', 'out')->sum('amount');

        return Inertia::render('Cashbox/Index', [
            'balance' => $cashbox->currentBalance(),
            'totals' => [
                'in' => round($in, 2),
                'out' => round($out, 2),
            ],
            'transactions' => $transactions,
            'filters' => $request->only('type', 'from', 'to'),
        ]);
    }

    public function store(Request $request, CashboxService $cashbox): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:in,out'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'transaction_date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:255'],
        ]);

        try {
            $cashbox->record(
                $data['type'],
                (float) $data['amount'],
                $data['description'],
                null,
                null,
                $request->user()->id,
                $data['transaction_date'],
            );
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'تم تسجيل حركة الخزنة.');
    }
}
