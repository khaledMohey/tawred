import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { money } from '@/lib/format';
import { Head, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

export default function Show({ supplier, ledger, openInvoices }: { supplier: any; ledger: any[]; openInvoices: any[] }) {
    const form = useForm({
        amount: 0,
        purchase_invoice_id: '',
        payment_date: new Date().toISOString().slice(0, 10),
        notes: '',
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(route('suppliers.pay', supplier.id));
    };

    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold">كشف حساب مورد: {supplier.name}</h2>}>
            <Head title={`مورد ${supplier.name}`} />
            <div className="mx-auto max-w-7xl space-y-4 px-4 sm:px-6 lg:px-8">
                <div className="rounded-2xl border bg-white p-5 shadow-sm">
                    <div className="text-sm text-slate-500">الرصيد الحالي (علينا)</div>
                    <div className="text-3xl font-bold">{money(supplier.balance)}</div>
                </div>

                <form onSubmit={submit} className="grid gap-3 rounded-2xl border bg-white p-5 shadow-sm md:grid-cols-4">
                    <TextInput type="number" value={form.data.amount} onChange={(e) => form.setData('amount', Number(e.target.value))} placeholder="مبلغ الصرف" />
                    <select className="rounded-md border-slate-300" value={form.data.purchase_invoice_id} onChange={(e) => form.setData('purchase_invoice_id', e.target.value)}>
                        <option value="">بدون ربط بفاتورة</option>
                        {openInvoices.map((inv) => <option key={inv.id} value={inv.id}>{inv.number} متبقي {money(Number(inv.subtotal) - Number(inv.paid_amount))}</option>)}
                    </select>
                    <TextInput type="date" value={form.data.payment_date} onChange={(e) => form.setData('payment_date', e.target.value)} />
                    <PrimaryButton disabled={form.processing}>سند صرف</PrimaryButton>
                </form>

                <div className="overflow-hidden rounded-2xl border bg-white shadow-sm">
                    <table className="min-w-full text-sm">
                        <thead className="bg-slate-50"><tr>
                            <th className="px-4 py-3 text-right">التاريخ</th>
                            <th className="px-4 py-3 text-right">النوع</th>
                            <th className="px-4 py-3 text-right">الرقم</th>
                            <th className="px-4 py-3 text-right">مدين</th>
                            <th className="px-4 py-3 text-right">دائن</th>
                            <th className="px-4 py-3 text-right">الرصيد</th>
                        </tr></thead>
                        <tbody className="divide-y">
                            <tr>
                                <td className="px-4 py-3" colSpan={3}>رصيد افتتاحي</td>
                                <td className="px-4 py-3">{money(supplier.opening_balance)}</td>
                                <td className="px-4 py-3">0</td>
                                <td className="px-4 py-3">{money(supplier.opening_balance)}</td>
                            </tr>
                            {ledger.map((row, idx) => (
                                <tr key={idx}>
                                    <td className="px-4 py-3">{row.date}</td>
                                    <td className="px-4 py-3">{row.type}</td>
                                    <td className="px-4 py-3">{row.number}</td>
                                    <td className="px-4 py-3">{money(row.debit)}</td>
                                    <td className="px-4 py-3">{money(row.credit)}</td>
                                    <td className="px-4 py-3">{money(row.balance)}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
