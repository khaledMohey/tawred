import Checkbox from '@/Components/Checkbox';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

export default function Form({ customer }: { customer: any | null }) {
    const isEdit = !!customer?.id;
    const { data, setData, post, put, processing } = useForm({
        name: customer?.name || '',
        phone: customer?.phone || '',
        email: customer?.email || '',
        address: customer?.address || '',
        opening_balance: customer?.opening_balance || 0,
        is_active: customer?.is_active ?? true,
        notes: customer?.notes || '',
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        isEdit ? put(route('customers.update', customer.id)) : post(route('customers.store'));
    };

    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold">{isEdit ? 'تعديل تاجر' : 'إضافة تاجر'}</h2>}>
            <Head title="تاجر" />
            <form onSubmit={submit} className="mx-auto max-w-3xl space-y-4 rounded-2xl border bg-white p-6 shadow-sm">
                <div><InputLabel value="الاسم" /><TextInput className="mt-1 w-full" value={data.name} onChange={(e) => setData('name', e.target.value)} /></div>
                <div className="grid gap-4 md:grid-cols-2">
                    <div><InputLabel value="الهاتف" /><TextInput className="mt-1 w-full" value={data.phone} onChange={(e) => setData('phone', e.target.value)} /></div>
                    <div><InputLabel value="البريد" /><TextInput className="mt-1 w-full" value={data.email} onChange={(e) => setData('email', e.target.value)} /></div>
                </div>
                <div><InputLabel value="العنوان" /><TextInput className="mt-1 w-full" value={data.address} onChange={(e) => setData('address', e.target.value)} /></div>
                <div><InputLabel value="رصيد افتتاحي (مدين علينا تحصيله)" /><TextInput type="number" className="mt-1 w-full" value={data.opening_balance} onChange={(e) => setData('opening_balance', Number(e.target.value))} /></div>
                <label className="flex items-center gap-2 text-sm"><Checkbox checked={data.is_active} onChange={(e) => setData('is_active', e.target.checked)} /> نشط</label>
                <PrimaryButton disabled={processing}>حفظ</PrimaryButton>
            </form>
        </AuthenticatedLayout>
    );
}
