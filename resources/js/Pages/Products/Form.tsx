import Checkbox from '@/Components/Checkbox';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

type Product = {
    id?: number;
    sku?: string;
    name?: string;
    unit?: string;
    min_stock?: number;
    is_active?: boolean;
    notes?: string;
};

export default function Form({ product }: { product: Product | null }) {
    const isEdit = !!product?.id;
    const { data, setData, post, put, processing, errors } = useForm({
        sku: product?.sku || '',
        name: product?.name || '',
        unit: product?.unit || 'قطعة',
        min_stock: product?.min_stock ?? 0,
        is_active: product?.is_active ?? true,
        notes: product?.notes || '',
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        if (isEdit) {
            put(route('products.update', product!.id));
        } else {
            post(route('products.store'));
        }
    };

    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold">{isEdit ? 'تعديل منتج' : 'إضافة منتج'}</h2>}>
            <Head title={isEdit ? 'تعديل منتج' : 'إضافة منتج'} />
            <div className="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
                <form onSubmit={submit} className="space-y-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div>
                        <InputLabel value="الكود" />
                        <TextInput className="mt-1 w-full" value={data.sku} onChange={(e) => setData('sku', e.target.value)} />
                        <InputError message={errors.sku} />
                    </div>
                    <div>
                        <InputLabel value="الاسم" />
                        <TextInput className="mt-1 w-full" value={data.name} onChange={(e) => setData('name', e.target.value)} />
                        <InputError message={errors.name} />
                    </div>
                    <div className="grid gap-4 md:grid-cols-2">
                        <div>
                            <InputLabel value="الوحدة" />
                            <TextInput className="mt-1 w-full" value={data.unit} onChange={(e) => setData('unit', e.target.value)} />
                            <InputError message={errors.unit} />
                        </div>
                        <div>
                            <InputLabel value="الحد الأدنى للمخزون" />
                            <TextInput type="number" className="mt-1 w-full" value={data.min_stock} onChange={(e) => setData('min_stock', Number(e.target.value))} />
                            <InputError message={errors.min_stock} />
                        </div>
                    </div>
                    <div>
                        <InputLabel value="ملاحظات" />
                        <TextInput className="mt-1 w-full" value={data.notes} onChange={(e) => setData('notes', e.target.value)} />
                    </div>
                    <label className="flex items-center gap-2 text-sm">
                        <Checkbox checked={data.is_active} onChange={(e) => setData('is_active', e.target.checked)} />
                        نشط
                    </label>
                    <PrimaryButton disabled={processing}>حفظ</PrimaryButton>
                </form>
            </div>
        </AuthenticatedLayout>
    );
}
