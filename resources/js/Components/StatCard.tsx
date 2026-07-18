import { PropsWithChildren } from 'react';

export default function StatCard({
    title,
    value,
    hint,
    tone = 'default',
}: PropsWithChildren<{
    title: string;
    value: string | number;
    hint?: string;
    tone?: 'default' | 'green' | 'blue' | 'amber' | 'rose';
}>) {
    const tones = {
        default: 'border-slate-200 bg-white',
        green: 'border-emerald-200 bg-emerald-50',
        blue: 'border-sky-200 bg-sky-50',
        amber: 'border-amber-200 bg-amber-50',
        rose: 'border-rose-200 bg-rose-50',
    };

    return (
        <div className={`rounded-2xl border p-5 shadow-sm ${tones[tone]}`}>
            <div className="text-sm font-medium text-slate-500">{title}</div>
            <div className="mt-2 text-2xl font-bold text-slate-900">{value}</div>
            {hint && <div className="mt-1 text-xs text-slate-500">{hint}</div>}
        </div>
    );
}
