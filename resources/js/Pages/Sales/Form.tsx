import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { money } from '@/lib/format';
import { Head, useForm } from '@inertiajs/react';
import { FormEvent, useMemo, useState } from 'react';

type PreviewItem = {
    product_id: number;
    quantity: number;
    unit_price: number;
    unit_cost: number;
    line_total: number;
    line_cost: number;
    line_profit: number;
    allocations: Array<{ batch_date: string; quantity: number; unit_price: number; unit_cost: number }>;
};

export default function Form({
    customers,
    warehouses,
    products,
}: {
    invoice: any | null;
    customers: Array<{ id: number; name: string }>;
    warehouses: Array<{ id: number; name: string; is_default: boolean }>;
    products: Array<{ id: number; name: string; sku: string; unit: string; available_quantity: number }>;
}) {
    const defaultWarehouse = warehouses.find((w) => w.is_default)?.id || warehouses[0]?.id || '';
    const { data, setData, post, processing } = useForm({
        customer_id: '',
        warehouse_id: defaultWarehouse as number | string,
        invoice_date: new Date().toISOString().slice(0, 10),
        due_date: '',
        notes: '',
        paid_amount: 0,
        post: true,
        items: [{ product_id: '' as number | '', quantity: 1 }],
    });
    const [preview, setPreview] = useState<PreviewItem[]>([]);
    const [previewError, setPreviewError] = useState('');

    const totals = useMemo(() => ({
        sale: preview.reduce((s, i) => s + i.line_total, 0),
        cost: preview.reduce((s, i) => s + i.line_cost, 0),
        profit: preview.reduce((s, i) => s + i.line_profit, 0),
    }), [preview]);

    const updateItem = (index: number, key: 'product_id' | 'quantity', value: string | number) => {
        const items = [...data.items];
        items[index] = { ...items[index], [key]: value };
        setData('items', items);
    };

    const loadPreview = async () => {
        setPreviewError('');
        try {
            const response = await fetch(route('sales.preview'), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || '',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    warehouse_id: data.warehouse_id,
                    items: data.items,
                }),
            });
            const res = await response.json();
            if (!response.ok) {
                throw new Error(res.message || 'تعذر حساب توزيع FIFO');
            }
            setPreview(res.items);
            if (!data.paid_amount) {
                setData('paid_amount', res.items.reduce((s: number, i: PreviewItem) => s + i.line_total, 0));
            }
        } catch (error: any) {
            setPreview([]);
            setPreviewError(error?.message || 'تعذر حساب توزيع FIFO');
        }
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post(route('sales.store'));
    };

    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold">فاتورة بيع (FIFO)</h2>}>
            <Head title="فاتورة بيع" />
            <form onSubmit={submit} className="mx-auto max-w-7xl space-y-4 px-4 sm:px-6 lg:px-8">
                <div className="grid gap-4 rounded-2xl border bg-white p-5 shadow-sm md:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <InputLabel value="التاجر" />
                        <select className="mt-1 w-full rounded-md border-slate-300" value={data.customer_id} onChange={(e) => setData('customer_id', e.target.value)}>
                            <option value="">اختر التاجر</option>
                            {customers.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
                        </select>
                    </div>
                    <div>
                        <InputLabel value="المخزن" />
                        <select className="mt-1 w-full rounded-md border-slate-300" value={data.warehouse_id} onChange={(e) => setData('warehouse_id', e.target.value)}>
                            {warehouses.map((w) => <option key={w.id} value={w.id}>{w.name}</option>)}
                        </select>
                    </div>
                    <div>
                        <InputLabel value="تاريخ الفاتورة" />
                        <TextInput type="date" className="mt-1 w-full" value={data.invoice_date} onChange={(e) => setData('invoice_date', e.target.value)} />
                    </div>
                    <div>
                        <InputLabel value="تاريخ الاستحقاق" />
                        <TextInput type="date" className="mt-1 w-full" value={data.due_date} onChange={(e) => setData('due_date', e.target.value)} />
                    </div>
                </div>

                <div className="rounded-2xl border bg-white p-5 shadow-sm">
                    <div className="mb-3 flex items-center justify-between">
                        <h3 className="font-semibold">البنود — السعر من أقدم دفعات المخزن</h3>
                        <div className="flex gap-3">
                            <button type="button" className="text-sm text-indigo-600" onClick={loadPreview}>معاينة FIFO</button>
                            <button type="button" className="text-sm text-indigo-600" onClick={() => setData('items', [...data.items, { product_id: '', quantity: 1 }])}>+ بند</button>
                        </div>
                    </div>
                    <div className="space-y-3">
                        {data.items.map((item, index) => {
                            const product = products.find((p) => p.id === Number(item.product_id));
                            return (
                                <div key={index} className="grid gap-2 rounded-xl bg-slate-50 p-3 md:grid-cols-3">
                                    <select className="rounded-md border-slate-300 md:col-span-2" value={item.product_id} onChange={(e) => updateItem(index, 'product_id', e.target.value)}>
                                        <option value="">المنتج</option>
                                        {products.map((p) => <option key={p.id} value={p.id}>{p.name} (متاح {p.available_quantity})</option>)}
                                    </select>
                                    <div>
                                        <TextInput type="number" step="0.001" value={item.quantity} onChange={(e) => updateItem(index, 'quantity', Number(e.target.value))} />
                                        {product && <div className="mt-1 text-xs text-slate-500">متاح: {product.available_quantity}</div>}
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                    {previewError && <div className="mt-3 text-sm text-rose-600">{previewError}</div>}
                    {preview.length > 0 && (
                        <div className="mt-4 space-y-2 rounded-xl border border-indigo-100 bg-indigo-50 p-4 text-sm">
                            {preview.map((item, idx) => (
                                <div key={idx}>
                                    <div className="font-medium">بند #{idx + 1}: بيع {money(item.line_total)} | تكلفة {money(item.line_cost)} | ربح {money(item.line_profit)}</div>
                                    <div className="text-xs text-slate-600">
                                        {item.allocations.map((a, i) => (
                                            <span key={i} className="me-3">دفعة {a.batch_date}: {a.quantity} × بيع {money(a.unit_price)}</span>
                                        ))}
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}
                </div>

                <div className="grid gap-4 rounded-2xl border bg-white p-5 shadow-sm md:grid-cols-3">
                    <div>
                        <InputLabel value="المحصل الآن" />
                        <TextInput type="number" className="mt-1 w-full" value={data.paid_amount} onChange={(e) => setData('paid_amount', Number(e.target.value))} />
                        <div className="mt-2 flex gap-2 text-xs">
                            <button type="button" className="rounded bg-slate-100 px-2 py-1" onClick={() => setData('paid_amount', 0)}>آجل</button>
                            <button type="button" className="rounded bg-slate-100 px-2 py-1" onClick={() => setData('paid_amount', Number((totals.sale / 2).toFixed(2)))}>نصف</button>
                            <button type="button" className="rounded bg-slate-100 px-2 py-1" onClick={() => setData('paid_amount', Number(totals.sale.toFixed(2)))}>كامل</button>
                        </div>
                    </div>
                    <div>
                        <InputLabel value="ملاحظات" />
                        <TextInput className="mt-1 w-full" value={data.notes} onChange={(e) => setData('notes', e.target.value)} />
                    </div>
                    <div className="rounded-xl bg-emerald-50 p-4 text-sm">
                        <div>المبيعات: {money(totals.sale)}</div>
                        <div>التكلفة FIFO: {money(totals.cost)}</div>
                        <div className="font-bold">الربح: {money(totals.profit)}</div>
                    </div>
                </div>

                <PrimaryButton disabled={processing} onClick={() => setData('post', true)}>حفظ وترحيل FIFO</PrimaryButton>
            </form>
        </AuthenticatedLayout>
    );
}
