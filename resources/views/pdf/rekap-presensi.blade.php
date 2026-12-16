<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Presensi KKNM UNSUB</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; }
        h1 { font-size: 16px; margin-bottom: 4px; }
        .meta { color: #4b5563; margin-bottom: 14px; font-size: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #d1d5db; padding: 6px; text-align: left; }
        th { background-color: #f3f4f6; font-weight: bold; }
        .badge { padding: 2px 5px; border-radius: 3px; font-size: 9px; font-weight: bold; }
        .hadir { background: #dcfce7; color: #166534; }
        .telat { background: #fef9c3; color: #854d0e; }
    </style>
</head>
<body>
    <h1>Rekapitulasi Presensi KKNM Universitas Subang</h1>
    <div class="meta">
        Posko: <strong>{{ $posko?->nama_posko ?? 'Semua Posko' }}</strong> |
        Dicetak: {{ $tanggalCetak }}
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>Nama Mahasiswa</th>
                <th>NPM</th>
                <th>Masuk</th>
                <th>Pulang</th>
                <th>Jarak (m)</th>
                <th>Akurasi GPS</th>
                <th>Passkey</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($dataPresensi as $idx => $item)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>{{ optional($item->date)->format('d/m/Y') }}</td>
                    <td>{{ $item->user?->name ?? '-' }}</td>
                    <td>{{ $item->user?->npm_or_nidn ?? '-' }}</td>
                    <td>{{ $item->check_in_at ? $item->check_in_at->format('H:i:s') : '-' }}</td>
                    <td>{{ $item->check_out_at ? $item->check_out_at->format('H:i:s') : '-' }}</td>
                    <td>{{ $item->distance_meter !== null ? number_format((float) $item->distance_meter, 1) : '-' }}</td>
                    <td>{{ $item->akurasi_meter !== null ? number_format((float) $item->akurasi_meter, 1) . ' m' : '-' }}</td>
                    <td>{{ $item->passkey_verified ? 'Ya' : 'Tidak' }}</td>
                    <td>
                        <span class="badge {{ $item->status === 'terlambat' ? 'telat' : 'hadir' }}">
                            {{ strtoupper((string) $item->status) }}
                        </span>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" style="text-align: center;">Belum ada data presensi.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
