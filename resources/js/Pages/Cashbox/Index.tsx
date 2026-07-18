import PrimaryButton from '@/Components/PrimaryButton';
import StatCard from '@/Components/StatCard';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { money } from '@/lib/format';
import { Paginated } from '@/types';
import { Head, router, useForm } from '@inertiajs/react';
import { FormEvent, useState } from 'react';

type Tx = {
    id: number;
    type: string;
    amount: number;
    balance_after: number;
    transaction_date: string;
    description: string;
};

export default function Index({
    balance,
    totals,
    transactions,
    filters,
}: {
    balance: number;
    totals: { in: number; out: number };
    transactions: Paginated<Tx>;
    filters: { type?: string; from?: string; to?: string };
}) {
    const [type, setType] = useState(filters.type || '');
    const [from, setFrom] = useState(filters.from || '');
    const [to, setTo] = useState(filters.to || '');
    const form = useForm({
        type: 'in',
        amount: 0,
        transaction_date: new Date().toISOString().slice(0, 10),
        description: '',
    });

    const filter = (e: FormEvent) => {
        e.preventDefault();
        router.get(route('cashbox.index'), { type: type || undefined, from: from || undefined, to: to || undefined }, { preserveState: true });
    };

    const store = (e: FormEvent) => {
        e.preventDefault();
        form.post(route('cashbox.store'), { onSuccess: () => form.reset('amount', 'description') });
    };

    const typeLabel: Record<string, string> = { opening: 'افتتاحي', in: 'قبض', out: 'صرف' };

    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold">الخزنة</h2>}>
            <Head title="الخزنة" />
            <div className="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                <div className="grid gap-4 md:grid-cols-3">
                    <StatCard title="الرصيد الحالي" value={money(balance)} tone="green" />
                    <StatCard title="إجمالي القبض/افتتاحي" value={money(totals.in)} tone="blue" />
                    <StatCard title="إجمالي الصرف" value={money(totals.out)} tone="rose" />
                </div>

                <form onSubmit={store} className="grid gap-3 rounded-2xl border bg-white p-5 shadow-sm md:grid-cols-5">
                    <select className="rounded-md border-slate-300" value={form.data.type} onChange={(e) => form.setData('type', e.target.value)}>
                        <option value="in">قبض يدوي</option>
                        <option value="out">صرف يدوي</option>
                    </select>
                    <TextInput type="number" value={form.data.amount} onChange={(e) => form.setData('amount', Number(e.target.value))} placeholder="المبلغ" />
                    <TextInput type="date" value={form.data.transaction_date} onChange={(e) => form.setData('transaction_date', e.target.value)} />
                    <TextInput value={form.data.description} onChange={(e) => form.setData('description', e.target.value)} placeholder="الوصف" />
                    <PrimaryButton disabled={form.processing}>تسجيل</PrimaryButton>
                </form>

                <form onSubmit={filter} className="flex flex-col gap-2 md:flex-row">
                    <select className="rounded-md border-slate-300" value={type} onChange={(e) => setType(e.target.value)}>
                        <option value="">كل الأنواع</option>
                        <option value="in">قبض</option>
                        <option value="out">صرف</option>
                        <option value="opening">افتتاحي</option>
                    </select>
                    <TextInput type="date" value={from} onChange={(e) => setFrom(e.target.value)} />
                    <TextInput type="date" value={to} onChange={(e) => setTo(e.target.value)} />
                    <PrimaryButton>تصفية</PrimaryButton>
                </form>

                <div className="overflow-hidden rounded-2xl border bg-white shadow-sm">
                    <table className="min-w-full text-sm">
                        <thead className="bg-slate-50"><tr>
                            <th className="px-4 py-3 text-right">التاريخ</th>
                            <th className="px-4 py-3 text-right">النوع</th>
                            <th className="px-4 py-3 text-right">المبلغ</th>
                            <th className="px-4 py-3 text-right">الرصيد بعد</th>
                            <th className="px-4 py-3 text-right">الوصف</th>
                        </tr></thead>
                        <tbody className="divide-y">
                            {transactions.data.map((tx) => (
                                <tr key={tx.id}>
                                    <td className="px-4 py-3">{tx.transaction_date}</td>
                                    <td className="px-4 py-3">{typeLabel[tx.type] || tx.type}</td>
                                    <td className="px-4 py-3">{money(tx.amount)}</td>
                                    <td className="px-4 py-3">{money(tx.balance_after)}</td>
                                    <td className="px-4 py-3">{tx.description}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
