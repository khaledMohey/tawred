import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { money } from '@/lib/format';
import { Head, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

type Item = { product_id: number | ''; quantity: number; unit_cost: number; sale_price: number };

export default function Form({
    invoice,
    suppliers,
    warehouses,
    products,
}: {
    invoice: any | null;
    suppliers: Array<{ id: number; name: string }>;
    warehouses: Array<{ id: number; name: string; is_default: boolean }>;
    products: Array<{ id: number; name: string; sku: string; unit: string }>;
}) {
    const defaultWarehouse = warehouses.find((w) => w.is_default)?.id || warehouses[0]?.id || '';
    const { data, setData, post, put, processing } = useForm({
        supplier_id: invoice?.supplier_id || '',
        warehouse_id: invoice?.warehouse_id || defaultWarehouse,
        invoice_date: invoice?.invoice_date?.slice?.(0, 10) || new Date().toISOString().slice(0, 10),
        due_date: invoice?.due_date?.slice?.(0, 10) || '',
        notes: invoice?.notes || '',
        paid_amount: invoice?.paid_amount || 0,
        post: true,
        items: (invoice?.items?.map((i: any) => ({
            product_id: i.product_id,
            quantity: Number(i.quantity),
            unit_cost: Number(i.unit_cost),
            sale_price: Number(i.sale_price),
        })) || [{ product_id: '', quantity: 1, unit_cost: 0, sale_price: 0 }]) as Item[],
    });

    const subtotal = data.items.reduce((sum, item) => sum + Number(item.quantity || 0) * Number(item.unit_cost || 0), 0);

    const updateItem = (index: number, key: keyof Item, value: string | number) => {
        const items = [...data.items];
        items[index] = { ...items[index], [key]: value };
        setData('items', items);
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        if (invoice?.id) {
            put(route('purchases.update', invoice.id));
        } else {
            post(route('purchases.store'));
        }
    };

    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold">{invoice ? 'تعديل فاتورة شراء' : 'فاتورة شراء جديدة'}</h2>}>
            <Head title="فاتورة شراء" />
            <form onSubmit={submit} className="mx-auto max-w-7xl space-y-4 px-4 sm:px-6 lg:px-8">
                <div className="grid gap-4 rounded-2xl border bg-white p-5 shadow-sm md:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <InputLabel value="المورد" />
                        <select className="mt-1 w-full rounded-md border-slate-300" value={data.supplier_id} onChange={(e) => setData('supplier_id', e.target.value)}>
                            <option value="">اختر المورد</option>
                            {suppliers.map((s) => <option key={s.id} value={s.id}>{s.name}</option>)}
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
                        <InputLabel value="تاريخ الاستحقاق (آجل)" />
                        <TextInput type="date" className="mt-1 w-full" value={data.due_date} onChange={(e) => setData('due_date', e.target.value)} />
                    </div>
                </div>

                <div className="rounded-2xl border bg-white p-5 shadow-sm">
                    <div className="mb-3 flex items-center justify-between">
                        <h3 className="font-semibold">البنود (كل بند = دفعة بسعر شراء وبيع)</h3>
                        <button type="button" className="text-sm text-indigo-600" onClick={() => setData('items', [...data.items, { product_id: '', quantity: 1, unit_cost: 0, sale_price: 0 }])}>
                            + بند
                        </button>
                    </div>
                    <div className="space-y-3">
                        {data.items.map((item, index) => (
                            <div key={index} className="grid gap-2 rounded-xl bg-slate-50 p-3 md:grid-cols-5">
                                <select className="rounded-md border-slate-300 md:col-span-2" value={item.product_id} onChange={(e) => updateItem(index, 'product_id', e.target.value)}>
                                    <option value="">المنتج</option>
                                    {products.map((p) => <option key={p.id} value={p.id}>{p.name} ({p.sku})</option>)}
                                </select>
                                <TextInput type="number" step="0.001" value={item.quantity} onChange={(e) => updateItem(index, 'quantity', Number(e.target.value))} placeholder="الكمية" />
                                <TextInput type="number" step="0.0001" value={item.unit_cost} onChange={(e) => updateItem(index, 'unit_cost', Number(e.target.value))} placeholder="سعر الشراء" />
                                <TextInput type="number" step="0.0001" value={item.sale_price} onChange={(e) => updateItem(index, 'sale_price', Number(e.target.value))} placeholder="سعر البيع للدفعة" />
                            </div>
                        ))}
                    </div>
                </div>

                <div className="grid gap-4 rounded-2xl border bg-white p-5 shadow-sm md:grid-cols-3">
                    <div>
                        <InputLabel value="المدفوع الآن (0 = آجل بالكامل)" />
                        <TextInput type="number" className="mt-1 w-full" value={data.paid_amount} onChange={(e) => setData('paid_amount', Number(e.target.value))} />
                        <div className="mt-2 flex gap-2 text-xs">
                            <button type="button" className="rounded bg-slate-100 px-2 py-1" onClick={() => setData('paid_amount', 0)}>آجل</button>
                            <button type="button" className="rounded bg-slate-100 px-2 py-1" onClick={() => setData('paid_amount', Number((subtotal / 2).toFixed(2)))}>نصف</button>
                            <button type="button" className="rounded bg-slate-100 px-2 py-1" onClick={() => setData('paid_amount', Number(subtotal.toFixed(2)))}>كامل</button>
                        </div>
                    </div>
                    <div>
                        <InputLabel value="ملاحظات" />
                        <TextInput className="mt-1 w-full" value={data.notes} onChange={(e) => setData('notes', e.target.value)} />
                    </div>
                    <div className="rounded-xl bg-indigo-50 p-4">
                        <div className="text-sm text-slate-500">إجمالي الفاتورة</div>
                        <div className="text-2xl font-bold">{money(subtotal)}</div>
                        <div className="text-sm text-slate-500">المتبقي الآجل: {money(Math.max(0, subtotal - Number(data.paid_amount || 0)))}</div>
                    </div>
                </div>

                <div className="flex gap-3">
                    <PrimaryButton disabled={processing} onClick={() => setData('post', true)}>حفظ وترحيل</PrimaryButton>
                    <button type="submit" className="rounded-md bg-slate-200 px-4 py-2 text-sm" onClick={() => setData('post', false)} disabled={processing}>حفظ كمسودة</button>
                </div>
            </form>
        </AuthenticatedLayout>
    );
}
