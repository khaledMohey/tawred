import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { money } from '@/lib/format';
import { Head, router } from '@inertiajs/react';
import { FormEvent, useState } from 'react';

export default function Purchases({ rows, filters, total }: { rows: any[]; filters: { from?: string; to?: string }; total: number }) {
    const [from, setFrom] = useState(filters.from || '');
    const [to, setTo] = useState(filters.to || '');
    const submit = (e: FormEvent) => {
        e.preventDefault();
        router.get(route('reports.purchases'), { from, to }, { preserveState: true });
    };

    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold">تقرير المشتريات</h2>}>
            <Head title="تقرير المشتريات" />
            <div className="mx-auto max-w-7xl space-y-4 px-4 sm:px-6 lg:px-8">
                <form onSubmit={submit} className="flex flex-wrap gap-2">
                    <TextInput type="date" value={from} onChange={(e) => setFrom(e.target.value)} />
                    <TextInput type="date" value={to} onChange={(e) => setTo(e.target.value)} />
                    <PrimaryButton>عرض</PrimaryButton>
                    <a className="rounded-md bg-slate-100 px-4 py-2 text-sm" href={route('reports.purchases', { from, to, export: 'csv' })}>CSV</a>
                    <button type="button" onClick={() => window.print()} className="rounded-md bg-slate-800 px-4 py-2 text-sm text-white">طباعة</button>
                </form>
                <div className="rounded-xl bg-amber-50 p-4 font-semibold">الإجمالي: {money(total)}</div>
                <div className="overflow-hidden rounded-2xl border bg-white">
                    <table className="min-w-full text-sm">
                        <thead className="bg-slate-50"><tr>
                            <th className="px-3 py-2 text-right">الرقم</th>
                            <th className="px-3 py-2 text-right">التاريخ</th>
                            <th className="px-3 py-2 text-right">المورد</th>
                            <th className="px-3 py-2 text-right">الإجمالي</th>
                            <th className="px-3 py-2 text-right">المدفوع</th>
                        </tr></thead>
                        <tbody className="divide-y">
                            {rows.map((row) => (
                                <tr key={row.id}>
                                    <td className="px-3 py-2">{row.number}</td>
                                    <td className="px-3 py-2">{row.invoice_date}</td>
                                    <td className="px-3 py-2">{row.supplier?.name}</td>
                                    <td className="px-3 py-2">{money(row.subtotal)}</td>
                                    <td className="px-3 py-2">{money(row.paid_amount)}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
