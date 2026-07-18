import PrimaryButton from '@/Components/PrimaryButton';
import StatCard from '@/Components/StatCard';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { money, qty } from '@/lib/format';
import { Head, router } from '@inertiajs/react';
import { FormEvent, useState } from 'react';

type Batch = {
    id: number;
    batch_date: string;
    warehouse?: string;
    quantity_remaining: number;
    unit_cost: number;
    sale_price: number;
    purchase_value: number;
    sale_value: number;
};

type Card = {
    id: number;
    sku: string;
    name: string;
    unit: string;
    quantity: number;
    purchase_value: number;
    sale_value: number;
    expected_profit: number;
    batches: Batch[];
};

export default function Index({
    cards,
    totals,
    warehouses,
    filters,
}: {
    cards: Card[];
    totals: { quantity: number; purchase_value: number; sale_value: number; expected_profit: number };
    warehouses: Array<{ id: number; name: string }>;
    filters: { search?: string; warehouse_id?: number | null; show_empty?: boolean };
}) {
    const [search, setSearch] = useState(filters.search || '');
    const [warehouseId, setWarehouseId] = useState(filters.warehouse_id ? String(filters.warehouse_id) : '');
    const [openId, setOpenId] = useState<number | null>(null);

    const submit = (e: FormEvent) => {
        e.preventDefault();
        router.get(route('inventory.index'), {
            search,
            warehouse_id: warehouseId || undefined,
            show_empty: filters.show_empty ? 1 : undefined,
        }, { preserveState: true });
    };

    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold">المخزن والدفعات</h2>}>
            <Head title="المخزن" />
            <div className="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                <div className="grid gap-4 md:grid-cols-4">
                    <StatCard title="إجمالي الكمية" value={qty(totals.quantity)} />
                    <StatCard title="قيمة الشراء" value={money(totals.purchase_value)} tone="amber" />
                    <StatCard title="قيمة البيع المتوقعة" value={money(totals.sale_value)} tone="blue" />
                    <StatCard title="الربح المتوقع" value={money(totals.expected_profit)} tone="green" />
                </div>

                <form onSubmit={submit} className="flex flex-col gap-2 md:flex-row">
                    <TextInput className="w-full" value={search} onChange={(e) => setSearch(e.target.value)} placeholder="بحث عن منتج" />
                    <select className="rounded-md border-slate-300 shadow-sm" value={warehouseId} onChange={(e) => setWarehouseId(e.target.value)}>
                        <option value="">كل المخازن</option>
                        {warehouses.map((w) => <option key={w.id} value={w.id}>{w.name}</option>)}
                    </select>
                    <PrimaryButton>تصفية</PrimaryButton>
                </form>

                <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    {cards.map((card) => (
                        <div key={card.id} className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                            <div className="flex items-start justify-between gap-2">
                                <div>
                                    <div className="text-lg font-bold text-slate-900">{card.name}</div>
                                    <div className="text-sm text-slate-500">{card.sku} — {card.unit}</div>
                                </div>
                                <button type="button" className="text-sm text-indigo-600" onClick={() => setOpenId(openId === card.id ? null : card.id)}>
                                    الدفعات
                                </button>
                            </div>
                            <div className="mt-4 grid grid-cols-2 gap-3 text-sm">
                                <div className="rounded-xl bg-slate-50 p-3">
                                    <div className="text-slate-500">الكمية</div>
                                    <div className="font-semibold">{qty(card.quantity)}</div>
                                </div>
                                <div className="rounded-xl bg-amber-50 p-3">
                                    <div className="text-slate-500">قيمة الشراء</div>
                                    <div className="font-semibold">{money(card.purchase_value)}</div>
                                </div>
                                <div className="rounded-xl bg-sky-50 p-3">
                                    <div className="text-slate-500">قيمة البيع</div>
                                    <div className="font-semibold">{money(card.sale_value)}</div>
                                </div>
                                <div className="rounded-xl bg-emerald-50 p-3">
                                    <div className="text-slate-500">ربح متوقع</div>
                                    <div className="font-semibold">{money(card.expected_profit)}</div>
                                </div>
                            </div>

                            {openId === card.id && (
                                <div className="mt-4 space-y-2 border-t border-slate-100 pt-3">
                                    {card.batches.map((batch) => (
                                        <div key={batch.id} className="rounded-xl bg-slate-50 px-3 py-2 text-xs">
                                            <div className="font-medium">دفعة {batch.batch_date} — {batch.warehouse}</div>
                                            <div>متبقي {qty(batch.quantity_remaining)} | شراء {money(batch.unit_cost)} | بيع {money(batch.sale_price)}</div>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </div>
                    ))}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
