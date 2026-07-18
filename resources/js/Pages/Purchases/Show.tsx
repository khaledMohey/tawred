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
        payForm.post(route('purchases.pay', invoice.id));
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <h2 className="text-xl font-semibold">فاتورة شراء {invoice.number}</h2>
                    <div className="flex gap-2">
                        {invoice.status === 'draft' && (
                            <>
                                <PrimaryButton onClick={() => router.visit(route('purchases.edit', invoice.id))}>تعديل</PrimaryButton>
                                <PrimaryButton onClick={() => router.post(route('purchases.post', invoice.id), { paid_amount: invoice.paid_amount || 0 })}>ترحيل</PrimaryButton>
                            </>
                        )}
                        {invoice.status === 'posted' && (
                            <button className="rounded-md bg-rose-600 px-4 py-2 text-sm text-white" onClick={() => router.post(route('purchases.cancel', invoice.id))}>إلغاء وعكس</button>
                        )}
                    </div>
                </div>
            }
        >
            <Head title={`شراء ${invoice.number}`} />
            <div className="mx-auto max-w-7xl space-y-4 px-4 sm:px-6 lg:px-8">
                <div className="grid gap-4 md:grid-cols-4">
                    <div className="rounded-2xl border bg-white p-4"><div className="text-sm text-slate-500">المورد</div><div className="font-semibold">{invoice.supplier?.name}</div></div>
                    <div className="rounded-2xl border bg-white p-4"><div className="text-sm text-slate-500">المخزن</div><div className="font-semibold">{invoice.warehouse?.name}</div></div>
                    <div className="rounded-2xl border bg-white p-4"><div className="text-sm text-slate-500">الحالة</div><div className="font-semibold">{statusLabel[invoice.status]} / {statusLabel[invoice.payment_status]}</div></div>
                    <div className="rounded-2xl border bg-white p-4"><div className="text-sm text-slate-500">الإجمالي / المدفوع</div><div className="font-semibold">{money(invoice.subtotal)} / {money(invoice.paid_amount)}</div></div>
                </div>

                <div className="overflow-hidden rounded-2xl border bg-white shadow-sm">
                    <table className="min-w-full text-sm">
                        <thead className="bg-slate-50">
                            <tr>
                                <th className="px-4 py-3 text-right">المنتج</th>
                                <th className="px-4 py-3 text-right">الكمية</th>
                                <th className="px-4 py-3 text-right">سعر الشراء</th>
                                <th className="px-4 py-3 text-right">سعر البيع للدفعة</th>
                                <th className="px-4 py-3 text-right">الإجمالي</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {invoice.items?.map((item: any) => (
                                <tr key={item.id}>
                                    <td className="px-4 py-3">{item.product?.name}</td>
                                    <td className="px-4 py-3">{qty(item.quantity)}</td>
                                    <td className="px-4 py-3">{money(item.unit_cost)}</td>
                                    <td className="px-4 py-3">{money(item.sale_price)}</td>
                                    <td className="px-4 py-3">{money(item.line_total)}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>

                {invoice.status === 'posted' && Number(invoice.paid_amount) < Number(invoice.subtotal) && (
                    <form onSubmit={pay} className="flex flex-col gap-3 rounded-2xl border bg-white p-5 shadow-sm md:flex-row md:items-end">
                        <div>
                            <div className="text-sm text-slate-500">دفع جزئي / تسديد</div>
                            <TextInput type="number" className="mt-1" value={payForm.data.amount} onChange={(e) => payForm.setData('amount', Number(e.target.value))} />
                        </div>
                        <div>
                            <div className="text-sm text-slate-500">التاريخ</div>
                            <TextInput type="date" className="mt-1" value={payForm.data.payment_date} onChange={(e) => payForm.setData('payment_date', e.target.value)} />
                        </div>
                        <PrimaryButton disabled={payForm.processing}>تسجيل دفعة</PrimaryButton>
                    </form>
                )}
            </div>
        </AuthenticatedLayout>
    );
}
