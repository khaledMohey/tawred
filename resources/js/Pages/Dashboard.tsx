import StatCard from '@/Components/StatCard';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { money } from '@/lib/format';
import { Head, Link } from '@inertiajs/react';

type Props = {
    stats: Record<string, number>;
    lowStock: Array<{ id: number; name: string; sku: string; quantity: number; min_stock: number }>;
    duePurchases: Array<{ id: number; number: string; due_date: string; subtotal: number; paid_amount: number; supplier?: { name: string } }>;
    dueSales: Array<{ id: number; number: string; due_date: string; subtotal: number; paid_amount: number; customer?: { name: string } }>;
};

export default function Dashboard({ stats, lowStock, duePurchases, dueSales }: Props) {
    return (
        <AuthenticatedLayout
            header={<h2 className="text-xl font-semibold text-slate-800">لوحة التحكم</h2>}
        >
            <Head title="لوحة التحكم" />

            <div className="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    <StatCard title="مبيعات اليوم" value={money(stats.today_sales)} tone="blue" />
                    <StatCard title="مبيعات الشهر" value={money(stats.sales_month)} tone="blue" />
                    <StatCard title="مشتريات الشهر" value={money(stats.purchases_month)} tone="amber" />
                    <StatCard title="أرباح الشهر" value={money(stats.profit_month)} tone="green" />
                    <StatCard title="رصيد الخزنة" value={money(stats.cashbox_balance)} tone="green" />
                    <StatCard title="مستحقات الموردين" value={money(stats.supplier_debt)} tone="rose" />
                    <StatCard title="مستحقات التجار" value={money(stats.customer_debt)} tone="amber" />
                    <StatCard
                        title="قيمة المخزن"
                        value={money(stats.inventory_cost_value)}
                        hint={`قيمة البيع المتوقعة: ${money(stats.inventory_sale_value)}`}
                    />
                </div>

                <div className="grid gap-6 lg:grid-cols-3">
                    <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm lg:col-span-1">
                        <div className="mb-4 flex items-center justify-between">
                            <h3 className="font-semibold text-slate-800">تنبيه مخزون منخفض</h3>
                            <Link href={route('inventory.index')} className="text-sm text-indigo-600">المخزن</Link>
                        </div>
                        <div className="space-y-3">
                            {lowStock.length === 0 && <p className="text-sm text-slate-500">لا توجد تنبيهات.</p>}
                            {lowStock.map((item) => (
                                <div key={item.id} className="rounded-xl bg-rose-50 px-3 py-2 text-sm">
                                    <div className="font-medium text-slate-800">{item.name}</div>
                                    <div className="text-slate-500">متاح: {item.quantity} / الحد: {item.min_stock}</div>
                                </div>
                            ))}
                        </div>
                    </section>

                    <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <h3 className="mb-4 font-semibold text-slate-800">استحقاقات شراء قريبة</h3>
                        <div className="space-y-3">
                            {duePurchases.length === 0 && <p className="text-sm text-slate-500">لا توجد استحقاقات قريبة.</p>}
                            {duePurchases.map((inv) => (
                                <Link key={inv.id} href={route('purchases.show', inv.id)} className="block rounded-xl bg-slate-50 px-3 py-2 text-sm hover:bg-slate-100">
                                    <div className="font-medium">{inv.number} — {inv.supplier?.name}</div>
                                    <div className="text-slate-500">استحقاق {inv.due_date} | متبقي {money(Number(inv.subtotal) - Number(inv.paid_amount))}</div>
                                </Link>
                            ))}
                        </div>
                    </section>

                    <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <h3 className="mb-4 font-semibold text-slate-800">تحصيلات بيع قريبة</h3>
                        <div className="space-y-3">
                            {dueSales.length === 0 && <p className="text-sm text-slate-500">لا توجد استحقاقات قريبة.</p>}
                            {dueSales.map((inv) => (
                                <Link key={inv.id} href={route('sales.show', inv.id)} className="block rounded-xl bg-slate-50 px-3 py-2 text-sm hover:bg-slate-100">
                                    <div className="font-medium">{inv.number} — {inv.customer?.name}</div>
                                    <div className="text-slate-500">استحقاق {inv.due_date} | متبقي {money(Number(inv.subtotal) - Number(inv.paid_amount))}</div>
                                </Link>
                            ))}
                        </div>
                    </section>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
