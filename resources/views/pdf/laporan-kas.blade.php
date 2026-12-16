<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Keuangan Kas Posko KKNM UNSUB</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; }
        h1 { font-size: 16px; margin-bottom: 4px; }
        .meta { color: #4b5563; margin-bottom: 12px; font-size: 10px; }
        .summary { margin-bottom: 14px; }
        .summary td { border: 1px solid #d1d5db; padding: 8px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #d1d5db; padding: 6px; text-align: left; }
        th { background-color: #f3f4f6; font-weight: bold; }
        .right { text-align: right; }
    </style>
</head>
<body>
    <h1>Laporan Keuangan &amp; Kas Posko KKNM Universitas Subang</h1>
    <div class="meta">
        Posko: <strong>{{ $posko->nama_posko }}</strong> |
        Dicetak: {{ $tanggalCetak }}
    </div>

    <table class="summary">
        <tr>
            <td><strong>Total Pemasukan:</strong><br>Rp {{ number_format($totalPemasukan, 0, ',', '.') }}</td>
            <td><strong>Total Pengeluaran:</strong><br>Rp {{ number_format($totalPengeluaran, 0, ',', '.') }}</td>
            <td><strong>Saldo Akhir:</strong><br>Rp {{ number_format($saldoAkhir, 0, ',', '.') }}</td>
        </tr>
    </table>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>Jenis</th>
                <th>Kategori</th>
                <th>Keterangan</th>
                <th class="right">Nominal (Rp)</th>
                <th>Dicatat Oleh</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($daftarTransaksi as $idx => $item)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>{{ optional($item->transaction_date)->format('d/m/Y') }}</td>
                    <td>{{ $item->type === 'income' ? 'Pemasukan' : 'Pengeluaran' }}</td>
                    <td>{{ $item->category }}</td>
                    <td>{{ $item->description ?? '-' }}</td>
                    <td class="right">{{ number_format((int) $item->amount, 0, ',', '.') }}</td>
                    <td>{{ $item->pembuat?->name ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" style="text-align: center;">Belum ada transaksi kas.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
