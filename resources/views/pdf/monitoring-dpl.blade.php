<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Monitoring DPL KKNM UNSUB</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #1f2937; }
        h1 { font-size: 16px; margin-bottom: 4px; }
        h2 { font-size: 13px; margin-top: 16px; margin-bottom: 6px; }
        .meta { color: #4b5563; margin-bottom: 12px; font-size: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 4px; }
        th, td { border: 1px solid #d1d5db; padding: 5px; text-align: left; vertical-align: top; }
        th { background-color: #f3f4f6; font-weight: bold; }
    </style>
</head>
<body>
    <h1>Laporan Monitoring &amp; Evaluasi DPL KKNM Universitas Subang</h1>
    <div class="meta">
        Posko: <strong>{{ $posko->nama_posko }}</strong> (Desa {{ $posko->desa }}, Kec. {{ $posko->kecamatan }}) |
        DPL: <strong>{{ $posko->dpl?->name ?? '-' }}</strong> |
        Dicetak: {{ $tanggalCetak }}
    </div>

    <h2>1. Rekapitulasi Presensi Mahasiswa</h2>
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>Mahasiswa</th>
                <th>Masuk</th>
                <th>Pulang</th>
                <th>Jarak (m)</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($dataPresensi as $idx => $item)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>{{ optional($item->date)->format('d/m/Y') }}</td>
                    <td>{{ $item->user?->name ?? '-' }} ({{ $item->user?->npm_or_nidn ?? '-' }})</td>
                    <td>{{ $item->check_in_at ? $item->check_in_at->format('H:i') : '-' }}</td>
                    <td>{{ $item->check_out_at ? $item->check_out_at->format('H:i') : '-' }}</td>
                    <td>{{ $item->distance_meter !== null ? number_format((float) $item->distance_meter, 1) : '-' }}</td>
                    <td>{{ strtoupper((string) $item->status) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" style="text-align: center;">Belum ada data presensi.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <h2>2. Rekapitulasi Logbook Kegiatan Harian</h2>
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>Mahasiswa</th>
                <th>Kegiatan</th>
                <th>Status</th>
                <th>Catatan DPL</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($daftarLogbook as $idx => $item)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>{{ optional($item->date)->format('d/m/Y') }}</td>
                    <td>{{ $item->user?->name ?? '-' }}</td>
                    <td><strong>{{ $item->title }}</strong><br>{{ $item->activity_description }}</td>
                    <td>{{ strtoupper((string) $item->verification_status) }}</td>
                    <td>{{ $item->dpl_note ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="text-align: center;">Belum ada data logbook.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
