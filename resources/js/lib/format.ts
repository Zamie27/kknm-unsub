export function formatRupiah(nominal: number | null | undefined): string {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(nominal ?? 0);
}

export function formatTanggal(nilai: string | null | undefined): string {
    if (!nilai) return '-';
    const d = new Date(nilai);
    if (Number.isNaN(d.getTime())) return nilai;
    return d.toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
}

export function formatWaktu(nilai: string | null | undefined): string {
    if (!nilai) return '-';
    const d = new Date(nilai);
    if (Number.isNaN(d.getTime())) return nilai;
    return d.toLocaleTimeString('id-ID', {
        hour: '2-digit',
        minute: '2-digit',
    });
}

export function formatTanggalJam(nilai: string | null | undefined): string {
    if (!nilai) return '-';
    const d = new Date(nilai);
    if (Number.isNaN(d.getTime())) return nilai;
    return d.toLocaleString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}
