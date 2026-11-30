export const formatRupiah = (value: number | string | null | undefined): string => {
    if (value === null || value === undefined || value === '') return '-';
    return 'Rp ' + Number(value).toLocaleString('id-ID', { maximumFractionDigits: 0 });
};

export const statusClass = (status: string): string => {
    switch (status) {
        case 'pending':
            return 'bg-amber-50 text-amber-700 border-amber-200';
        case 'negotiating':
            return 'bg-sky-50 text-sky-700 border-sky-200';
        case 'accepted':
            return 'bg-emerald-50 text-emerald-700 border-emerald-200';
        case 'rejected':
            return 'bg-rose-50 text-rose-700 border-rose-200';
        default:
            return 'bg-zinc-100 text-zinc-700 border-zinc-200';
    }
};

