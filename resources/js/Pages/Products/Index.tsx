import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { money, qty } from '@/lib/format';
import { Paginated } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { FormEvent, useState } from 'react';

type ProductRow = {
    id: number;
    sku: string;
    name: string;
    unit: string;
    min_stock: number;
    is_active: boolean;
    quantity: number;
};

export default function Index({
    products,
    filters,
}: {
    products: Paginated<ProductRow>;
    filters: { search?: string };
}) {
    const [search, setSearch] = useState(filters.search || '');

    const submit = (e: FormEvent) => {
        e.preventDefault();
        router.get(route('products.index'), { search }, { preserveState: true });
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex items-center justify-between">
                    <h2 className="text-xl font-semibold text-slate-800">المنتجات</h2>
                    <Link href={route('products.create')}>
                        <PrimaryButton>إضافة منتج</PrimaryButton>
                    </Link>
                </div>
            }
        >
            <Head title="المنتجات" />
            <div className="mx-auto max-w-7xl space-y-4 px-4 sm:px-6 lg:px-8">
                <form onSubmit={submit} className="flex gap-2">
                    <TextInput className="w-full" value={search} onChange={(e) => setSearch(e.target.value)} placeholder="بحث بالاسم أو الكود" />
                    <PrimaryButton>بحث</PrimaryButton>
                </form>

                <div className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <table className="min-w-full divide-y divide-slate-200 text-sm">
                        <thead className="bg-slate-50 text-slate-600">
                            <tr>
                                <th className="px-4 py-3 text-right">الكود</th>
                                <th className="px-4 py-3 text-right">الاسم</th>
                                <th className="px-4 py-3 text-right">الوحدة</th>
                                <th className="px-4 py-3 text-right">الكمية</th>
                                <th className="px-4 py-3 text-right">الحد الأدنى</th>
                                <th className="px-4 py-3 text-right">الحالة</th>
                                <th className="px-4 py-3 text-right">إجراءات</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {products.data.map((product) => (
                                <tr key={product.id}>
                                    <td className="px-4 py-3">{product.sku}</td>
                                    <td className="px-4 py-3 font-medium">{product.name}</td>
                                    <td className="px-4 py-3">{product.unit}</td>
                                    <td className="px-4 py-3">{qty(product.quantity)}</td>
                                    <td className="px-4 py-3">{money(product.min_stock, 3)}</td>
                                    <td className="px-4 py-3">{product.is_active ? 'نشط' : 'موقوف'}</td>
                                    <td className="px-4 py-3">
                                        <Link href={route('products.edit', product.id)} className="text-indigo-600">تعديل</Link>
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
