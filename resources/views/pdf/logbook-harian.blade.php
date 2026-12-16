<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Logbook Harian KKNM UNSUB</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; }
        h1 { font-size: 16px; margin-bottom: 4px; }
        .meta { color: #4b5563; margin-bottom: 14px; font-size: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #d1d5db; padding: 6px; text-align: left; vertical-align: top; }
        th { background-color: #f3f4f6; font-weight: bold; }
    </style>
</head>
<body>
    <h1>Logbook Kegiatan Harian KKNM Universitas Subang</h1>
    <div class="meta">
        Mahasiswa: <strong>{{ $user->name }}</strong> ({{ $user->npm_or_nidn ?? '-' }}) |
        Dicetak: {{ $tanggalCetak }}
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 5%;">No</th>
                <th style="width: 12%;">Tanggal</th>
                <th style="width: 22%;">Judul Kegiatan</th>
                <th style="width: 31%;">Uraian Aktivitas</th>
                <th style="width: 12%;">Status DPL</th>
                <th style="width: 18%;">Catatan DPL</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($daftarLogbook as $idx => $item)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>{{ optional($item->date)->format('d/m/Y') }}</td>
                    <td>{{ $item->title }}</td>
                    <td>{{ $item->activity_description }}</td>
                    <td>{{ strtoupper((string) $item->verification_status) }}</td>
                    <td>{{ $item->dpl_note ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="text-align: center;">Belum ada catatan logbook.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
