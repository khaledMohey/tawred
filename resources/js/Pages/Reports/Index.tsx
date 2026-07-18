import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';

const reports = [
    { href: 'reports.inventory', title: 'تقييم المخزون والدفعات', desc: 'كميات وقيم الشراء والبيع لكل دفعة' },
    { href: 'reports.purchases', title: 'تقرير المشتريات', desc: 'فواتير الشراء المرحّلة حسب الفترة' },
    { href: 'reports.sales', title: 'تقرير المبيعات والأرباح', desc: 'المبيعات والتكلفة FIFO والربح' },
    { href: 'reports.suppliers', title: 'أرصدة الموردين', desc: 'المستحق علينا للموردين' },
    { href: 'reports.customers', title: 'أرصدة التجار', desc: 'المستحق لنا عند التجار' },
    { href: 'reports.cashbox', title: 'حركة الخزنة', desc: 'قبض وصرف ورصيد الخزنة' },
];

export default function Index() {
    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold">التقارير</h2>}>
            <Head title="التقارير" />
            <div className="mx-auto grid max-w-7xl gap-4 px-4 sm:px-6 md:grid-cols-2 lg:grid-cols-3 lg:px-8">
                {reports.map((report) => (
                    <Link key={report.href} href={route(report.href)} className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-indigo-300 hover:shadow">
                        <div className="text-lg font-bold text-slate-900">{report.title}</div>
                        <div className="mt-2 text-sm text-slate-500">{report.desc}</div>
                    </Link>
                ))}
            </div>
        </AuthenticatedLayout>
    );
}
