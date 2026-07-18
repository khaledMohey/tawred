export function money(value: number | string | null | undefined, digits = 2): string {
    const n = Number(value ?? 0);
    return n.toLocaleString('ar-EG', {
        minimumFractionDigits: digits,
        maximumFractionDigits: digits,
    });
}

export function qty(value: number | string | null | undefined): string {
    return money(value, 3);
}

export const statusLabel: Record<string, string> = {
    draft: 'مسودة',
    posted: 'مُرحّلة',
    cancelled: 'ملغاة',
    unpaid: 'آجل / غير مدفوع',
    partial: 'مدفوع جزئيًا',
    paid: 'مدفوع بالكامل',
};
