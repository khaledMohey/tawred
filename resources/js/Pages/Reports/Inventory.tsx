import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { money } from '@/lib/format';
import { Head } from '@inertiajs/react';

export default function Inventory({ rows }: { rows: any[] }) {
    return (
        <AuthenticatedLayout header={
            <div className="flex items-center justify-between">
                <h2 className="text-xl font-semibold">تقرير تقييم المخزون</h2>
                <a className="text-sm text-indigo-600" href={route('reports.inventory', { export: 'csv' })}>تصدير CSV</a>
            </div>
        }>
            <Head title="تقرير المخزون" />
            <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div className="overflow-hidden rounded-2xl border bg-white shadow-sm print:shadow-none">
                    <table className="min-w-full text-sm">
                        <thead className="bg-slate-50"><tr>
                            <th className="px-3 py-2 text-right">المنتج</th>
                            <th className="px-3 py-2 text-right">المخزن</th>
                            <th className="px-3 py-2 text-right">تاريخ الدفعة</th>
                            <th className="px-3 py-2 text-right">الكمية</th>
                            <th className="px-3 py-2 text-right">قيمة شراء</th>
                            <th className="px-3 py-2 text-right">قيمة بيع</th>
                        </tr></thead>
                        <tbody className="divide-y">
                            {rows.map((row, idx) => (
                                <tr key={idx}>
                                    <td className="px-3 py-2">{row.product}</td>
                                    <td className="px-3 py-2">{row.warehouse}</td>
                                    <td className="px-3 py-2">{row.batch_date}</td>
                                    <td className="px-3 py-2">{row.quantity}</td>
                                    <td className="px-3 py-2">{money(row.purchase_value)}</td>
                                    <td className="px-3 py-2">{money(row.sale_value)}</td>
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
