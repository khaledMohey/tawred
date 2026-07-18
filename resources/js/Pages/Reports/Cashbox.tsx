import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { money } from '@/lib/format';
import { Head, router } from '@inertiajs/react';
import { FormEvent, useState } from 'react';

export default function Cashbox({ rows, balance, filters }: { rows: any[]; balance: number; filters: { from?: string; to?: string } }) {
    const [from, setFrom] = useState(filters.from || '');
    const [to, setTo] = useState(filters.to || '');
    const submit = (e: FormEvent) => {
        e.preventDefault();
        router.get(route('reports.cashbox'), { from, to }, { preserveState: true });
    };

    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold">تقرير حركة الخزنة</h2>}>
            <Head title="تقرير الخزنة" />
            <div className="mx-auto max-w-7xl space-y-4 px-4 sm:px-6 lg:px-8">
                <form onSubmit={submit} className="flex flex-wrap gap-2">
                    <TextInput type="date" value={from} onChange={(e) => setFrom(e.target.value)} />
                    <TextInput type="date" value={to} onChange={(e) => setTo(e.target.value)} />
                    <PrimaryButton>عرض</PrimaryButton>
                    <a className="rounded-md bg-slate-100 px-4 py-2 text-sm" href={route('reports.cashbox', { from, to, export: 'csv' })}>CSV</a>
                    <button type="button" onClick={() => window.print()} className="rounded-md bg-slate-800 px-4 py-2 text-sm text-white">طباعة</button>
                </form>
                <div className="rounded-xl bg-emerald-50 p-4 font-semibold">الرصيد الحالي: {money(balance)}</div>
                <div className="overflow-hidden rounded-2xl border bg-white">
                    <table className="min-w-full text-sm">
                        <thead className="bg-slate-50"><tr>
                            <th className="px-3 py-2 text-right">التاريخ</th>
                            <th className="px-3 py-2 text-right">النوع</th>
                            <th className="px-3 py-2 text-right">المبلغ</th>
                            <th className="px-3 py-2 text-right">الرصيد بعد</th>
                            <th className="px-3 py-2 text-right">الوصف</th>
                        </tr></thead>
                        <tbody className="divide-y">
                            {rows.map((row) => (
                                <tr key={row.id}>
                                    <td className="px-3 py-2">{row.transaction_date}</td>
                                    <td className="px-3 py-2">{row.type}</td>
                                    <td className="px-3 py-2">{money(row.amount)}</td>
                                    <td className="px-3 py-2">{money(row.balance_after)}</td>
                                    <td className="px-3 py-2">{row.description}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
