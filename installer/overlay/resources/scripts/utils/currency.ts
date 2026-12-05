export const formatIdr = (n: number): string => `Rp ${Number(n || 0).toLocaleString('id-ID')}`;

/** "50000" -> "50K" for quick-amount chips (reference style). */
export const shortIdr = (rupiah: number): string => {
    const n = Number(rupiah || 0);
    if (n >= 1_000_000) return `${(n / 1_000_000).toLocaleString('id-ID').replace(',0', '')}JT`;
    if (n >= 1000) return `${Math.round(n / 1000)}K`;
    return String(n);
};

export const formatDate = (value?: string | null): string =>
    value ? new Date(value).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) : '-';