import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { money } from '@/lib/format';
import { Paginated } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { FormEvent, useState } from 'react';

type Row = { id: number; name: string; phone?: string; email?: string; is_active: boolean; balance: number };

export default function Index({ suppliers, filters }: { suppliers: Paginated<Row>; filters: { search?: string } }) {
    const [search, setSearch] = useState(filters.search || '');
    const submit = (e: FormEvent) => {
        e.preventDefault();
        router.get(route('suppliers.index'), { search }, { preserveState: true });
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex items-center justify-between">
                    <h2 className="text-xl font-semibold">الموردون</h2>
                    <Link href={route('suppliers.create')}><PrimaryButton>إضافة مورد</PrimaryButton></Link>
                </div>
            }
        >
            <Head title="الموردون" />
            <div className="mx-auto max-w-7xl space-y-4 px-4 sm:px-6 lg:px-8">
                <form onSubmit={submit} className="flex gap-2">
                    <TextInput className="w-full" value={search} onChange={(e) => setSearch(e.target.value)} placeholder="بحث" />
                    <PrimaryButton>بحث</PrimaryButton>
                </form>
                <div className="overflow-hidden rounded-2xl border bg-white shadow-sm">
                    <table className="min-w-full text-sm">
                        <thead className="bg-slate-50"><tr>
                            <th className="px-4 py-3 text-right">الاسم</th>
                            <th className="px-4 py-3 text-right">الهاتف</th>
                            <th className="px-4 py-3 text-right">الرصيد</th>
                            <th className="px-4 py-3 text-right"></th>
                        </tr></thead>
                        <tbody className="divide-y">
                            {suppliers.data.map((s) => (
                                <tr key={s.id}>
                                    <td className="px-4 py-3 font-medium">{s.name}</td>
                                    <td className="px-4 py-3">{s.phone || '-'}</td>
                                    <td className="px-4 py-3">{money(s.balance)}</td>
                                    <td className="px-4 py-3 space-x-2 space-x-reverse">
                                        <Link className="text-indigo-600" href={route('suppliers.show', s.id)}>كشف حساب</Link>
                                        <Link className="text-slate-600" href={route('suppliers.edit', s.id)}>تعديل</Link>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
