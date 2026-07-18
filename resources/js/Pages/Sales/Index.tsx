import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { money, statusLabel } from '@/lib/format';
import { Paginated } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { FormEvent, useState } from 'react';

type Invoice = {
    id: number;
    number: string;
    invoice_date: string;
    status: string;
    payment_status: string;
    subtotal: number;
    profit_total: number;
    paid_amount: number;
    customer?: { name: string };
};

export default function Index({ invoices, filters }: { invoices: Paginated<Invoice>; filters: { search?: string; status?: string } }) {
    const [search, setSearch] = useState(filters.search || '');
    const [status, setStatus] = useState(filters.status || '');

    const submit = (e: FormEvent) => {
        e.preventDefault();
        router.get(route('sales.index'), { search, status: status || undefined }, { preserveState: true });
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex items-center justify-between">
                    <h2 className="text-xl font-semibold">فواتير المبيعات</h2>
                    <Link href={route('sales.create')}><PrimaryButton>فاتورة بيع جديدة</PrimaryButton></Link>
                </div>
            }
        >
            <Head title="المبيعات" />
            <div className="mx-auto max-w-7xl space-y-4 px-4 sm:px-6 lg:px-8">
                <form onSubmit={submit} className="flex flex-col gap-2 md:flex-row">
                    <TextInput className="w-full" value={search} onChange={(e) => setSearch(e.target.value)} placeholder="رقم الفاتورة" />
                    <select className="rounded-md border-slate-300" value={status} onChange={(e) => setStatus(e.target.value)}>
                        <option value="">كل الحالات</option>
                        <option value="draft">مسودة</option>
                        <option value="posted">مُرحّلة</option>
                        <option value="cancelled">ملغاة</option>
                    </select>
                    <PrimaryButton>بحث</PrimaryButton>
                </form>
                <div className="overflow-hidden rounded-2xl border bg-white shadow-sm">
                    <table className="min-w-full text-sm">
                        <thead className="bg-slate-50">
                            <tr>
                                <th className="px-4 py-3 text-right">الرقم</th>
                                <th className="px-4 py-3 text-right">التاريخ</th>
                                <th className="px-4 py-3 text-right">التاجر</th>
                                <th className="px-4 py-3 text-right">المبيعات</th>
                                <th className="px-4 py-3 text-right">الربح</th>
                                <th className="px-4 py-3 text-right">الحالة</th>
                                <th className="px-4 py-3 text-right"></th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {invoices.data.map((invoice) => (
                                <tr key={invoice.id}>
                                    <td className="px-4 py-3 font-medium">{invoice.number}</td>
                                    <td className="px-4 py-3">{invoice.invoice_date}</td>
                                    <td className="px-4 py-3">{invoice.customer?.name}</td>
                                    <td className="px-4 py-3">{money(invoice.subtotal)}</td>
                                    <td className="px-4 py-3">{money(invoice.profit_total)}</td>
                                    <td className="px-4 py-3">{statusLabel[invoice.status]} / {statusLabel[invoice.payment_status]}</td>
                                    <td className="px-4 py-3"><Link className="text-indigo-600" href={route('sales.show', invoice.id)}>عرض</Link></td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
