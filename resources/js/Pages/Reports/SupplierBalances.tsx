import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { money } from '@/lib/format';
import { Head } from '@inertiajs/react';

export default function SupplierBalances({ rows }: { rows: any[] }) {
    return (
        <AuthenticatedLayout header={
            <div className="flex items-center justify-between">
                <h2 className="text-xl font-semibold">أرصدة الموردين</h2>
                <a className="text-sm text-indigo-600" href={route('reports.suppliers', { export: 'csv' })}>CSV</a>
            </div>
        }>
            <Head title="أرصدة الموردين" />
            <div className="mx-auto max-w-5xl px-4">
                <div className="overflow-hidden rounded-2xl border bg-white">
                    <table className="min-w-full text-sm">
                        <thead className="bg-slate-50"><tr>
                            <th className="px-4 py-3 text-right">المورد</th>
                            <th className="px-4 py-3 text-right">الهاتف</th>
                            <th className="px-4 py-3 text-right">الرصيد</th>
                        </tr></thead>
                        <tbody className="divide-y">
                            {rows.map((row, idx) => (
                                <tr key={idx}>
                                    <td className="px-4 py-3">{row.name}</td>
                                    <td className="px-4 py-3">{row.phone || '-'}</td>
                                    <td className="px-4 py-3">{money(row.balance)}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
                <button onClick={() => window.print()} className="mt-4 rounded-md bg-slate-800 px-4 py-2 text-sm text-white">طباعة</button>
            </div>
        </AuthenticatedLayout>
    );
}
