import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { money, qty, statusLabel } from '@/lib/format';
import { Head, router, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

export default function Show({ invoice }: { invoice: any }) {
    const payForm = useForm({
        amount: Number(invoice.subtotal) - Number(invoice.paid_amount),
        payment_date: new Date().toISOString().slice(0, 10),
    });

    const pay = (e: FormEvent) => {
        e.preventDefault();
        payForm.post(route('sales.pay', invoice.id));
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <h2 className="text-xl font-semibold">فاتورة بيع {invoice.number}</h2>
                    <div className="flex gap-2">
                        {invoice.status === 'draft' && (
                            <PrimaryButton onClick={() => router.post(route('sales.post', invoice.id), { paid_amount: 0 })}>ترحيل FIFO</PrimaryButton>
                        )}
                        {invoice.status === 'posted' && (
                            <button className="rounded-md bg-rose-600 px-4 py-2 text-sm text-white" onClick={() => router.post(route('sales.cancel', invoice.id))}>إلغاء واسترجاع المخزون</button>
                        )}
                    </div>
                </div>
            }
        >
            <Head title={`بيع ${invoice.number}`} />
            <div className="mx-auto max-w-7xl space-y-4 px-4 sm:px-6 lg:px-8">
                <div className="grid gap-4 md:grid-cols-4">
                    <div className="rounded-2xl border bg-white p-4"><div className="text-sm text-slate-500">التاجر</div><div className="font-semibold">{invoice.customer?.name}</div></div>
                    <div className="rounded-2xl border bg-white p-4"><div className="text-sm text-slate-500">الحالة</div><div className="font-semibold">{statusLabel[invoice.status]} / {statusLabel[invoice.payment_status]}</div></div>
                    <div className="rounded-2xl border bg-white p-4"><div className="text-sm text-slate-500">المبيعات / التكلفة</div><div className="font-semibold">{money(invoice.subtotal)} / {money(invoice.cost_total)}</div></div>
                    <div className="rounded-2xl border bg-emerald-50 p-4"><div className="text-sm text-slate-500">الربح</div><div className="font-semibold">{money(invoice.profit_total)}</div></div>
                </div>

                <div className="overflow-hidden rounded-2xl border bg-white shadow-sm">
                    <table className="min-w-full text-sm">
                        <thead className="bg-slate-50">
                            <tr>
                                <th className="px-4 py-3 text-right">المنتج</th>
                                <th className="px-4 py-3 text-right">الكمية</th>
                                <th className="px-4 py-3 text-right">سعر البيع</th>
                                <th className="px-4 py-3 text-right">التكلفة</th>
                                <th className="px-4 py-3 text-right">الربح</th>
                                <th className="px-4 py-3 text-right">توزيع FIFO</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {invoice.items?.map((item: any) => (
                                <tr key={item.id}>
                                    <td className="px-4 py-3">{item.product?.name}</td>
                                    <td className="px-4 py-3">{qty(item.quantity)}</td>
                                    <td className="px-4 py-3">{money(item.line_total)}</td>
                                    <td className="px-4 py-3">{money(item.line_cost)}</td>
                                    <td className="px-4 py-3">{money(item.line_profit)}</td>
                                    <td className="px-4 py-3 text-xs text-slate-600">
                                        {item.allocations?.map((a: any) => (
                                            <div key={a.id}>{a.quantity} من دفعة {a.batch?.batch_date} بسعر {money(a.unit_price)}</div>
                                        )) || '-'}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>

                {invoice.status === 'posted' && Number(invoice.paid_amount) < Number(invoice.subtotal) && (
                    <form onSubmit={pay} className="flex flex-col gap-3 rounded-2xl border bg-white p-5 shadow-sm md:flex-row md:items-end">
                        <div>
                            <div className="text-sm text-slate-500">تحصيل جزئي / كامل</div>
                            <TextInput type="number" className="mt-1" value={payForm.data.amount} onChange={(e) => payForm.setData('amount', Number(e.target.value))} />
                        </div>
                        <div>
                            <div className="text-sm text-slate-500">التاريخ</div>
                            <TextInput type="date" className="mt-1" value={payForm.data.payment_date} onChange={(e) => payForm.setData('payment_date', e.target.value)} />
                        </div>
                        <PrimaryButton disabled={payForm.processing}>تسجيل تحصيل</PrimaryButton>
                    </form>
                )}
            </div>
        </AuthenticatedLayout>
    );
}
