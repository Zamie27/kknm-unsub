<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\CustomRole;
use App\Models\Logbook;
use App\Models\PoskoSetting;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class MonitoringEvaluasiDplController extends Controller
{
    public function tampilkan(Request $request): Response
    {
        $user = $request->user();
        abort_if(! $user, 403);

        $poskoIds = $user->daftarPoskoIdYangDiakses();
        $daftarPosko = PoskoSetting::query()
            ->whereIn('id', $poskoIds)
            ->orderBy('nama_posko')
            ->get(['id', 'nama_posko', 'desa', 'kecamatan', 'radius_meter']);

        $poskoAktifId = $request->integer('posko_id') ?: ($daftarPosko->first()->id ?? null);
        if ($poskoAktifId && ! in_array($poskoAktifId, $poskoIds, true)) {
            abort(403, 'Anda tidak membina posko ini.');
        }

        $statusFilter = $request->string('status')->toString() ?: null;

        $rekapKehadiran = [];
        $daftarLogbook = collect();
        $riwayatPresensi = collect();

        if ($poskoAktifId) {
            $anggota = User::query()
                ->where('posko_id', $poskoAktifId)
                ->whereHas('customRole', fn ($q) => $q->whereIn('name', [CustomRole::MAHASISWA, CustomRole::ADMIN]))
                ->with('division:id,name')
                ->withCount([
                    'attendances as total_hadir' => fn ($q) => $q->where('posko_id', $poskoAktifId)->where('status', 'hadir'),
                    'attendances as total_terlambat' => fn ($q) => $q->where('posko_id', $poskoAktifId)->where('status', 'terlambat'),
                    'logbooks as total_logbook' => fn ($q) => $q->where('posko_id', $poskoAktifId),
                    'logbooks as logbook_disetujui' => fn ($q) => $q->where('posko_id', $poskoAktifId)->where('verification_status', 'approved'),
                ])
                ->orderBy('name')
                ->get(['id', 'name', 'npm_or_nidn', 'division_id', 'device_id']);

            $rekapKehadiran = $anggota->map(static fn (User $m): array => [
                'id' => $m->id,
                'name' => $m->name,
                'npm_or_nidn' => $m->npm_or_nidn,
                'divisi' => $m->division->name ?? '-',
                'device_terikat' => $m->device_id !== null,
                'total_hadir' => (int) $m->getAttribute('total_hadir'),
                'total_terlambat' => (int) $m->getAttribute('total_terlambat'),
                'total_presensi' => (int) $m->getAttribute('total_hadir') + (int) $m->getAttribute('total_terlambat'),
                'total_logbook' => (int) $m->getAttribute('total_logbook'),
                'logbook_disetujui' => (int) $m->getAttribute('logbook_disetujui'),
            ])->all();

            $daftarLogbook = Logbook::query()
                ->with(['user:id,name,npm_or_nidn', 'verifikator:id,name'])
                ->where('posko_id', $poskoAktifId)
                ->when($statusFilter, fn ($q) => $q->where('verification_status', $statusFilter))
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->get();

            $riwayatPresensi = Attendance::query()
                ->with('user:id,name,npm_or_nidn')
                ->where('posko_id', $poskoAktifId)
                ->orderByDesc('date')
                ->orderByDesc('check_in_at')
                ->limit(50)
                ->get();
        }

        return Inertia::render('monitoringDpl/HalamanMonitoringDpl', [
            'daftarPosko' => $daftarPosko,
            'poskoAktifId' => $poskoAktifId,
            'filterStatus' => $statusFilter,
            'rekapKehadiran' => $rekapKehadiran,
            'daftarLogbook' => $daftarLogbook,
            'riwayatPresensi' => $riwayatPresensi,
        ]);
    }

    public function validasiLogbook(Request $request, Logbook $logbook): RedirectResponse
    {
        $user = $request->user();
        abort_if(! $user, 403);

        $poskoIds = $user->daftarPoskoIdYangDiakses();
        if (! in_array($logbook->posko_id, $poskoIds, true)) {
            abort(403, 'Anda tidak berwenang memvalidasi logbook posko ini.');
        }

        $validated = $request->validate([
            'verification_status' => ['required', 'string', 'in:approved,rejected'],
            'dpl_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $logbook->update([
            'verification_status' => $validated['verification_status'],
            'dpl_note' => $validated['dpl_note'] ?? null,
            'verified_by' => $user->id,
            'verified_at' => now(),
        ]);

        return back()->with('sukses', 'Status validasi logbook berhasil diperbarui.');
    }

    public function eksporPdf(Request $request): HttpResponse
    {
        $user = $request->user();
        abort_if(! $user, 403);

        $poskoIds = $user->daftarPoskoIdYangDiakses();
        $poskoId = $request->integer('posko_id') ?: ($poskoIds[0] ?? null);
        abort_if(! $poskoId || ! in_array($poskoId, $poskoIds, true), 403);

        $posko = PoskoSetting::query()->with('dpl:id,name,npm_or_nidn')->findOrFail($poskoId);
        $dataPresensi = Attendance::query()
            ->with('user:id,name,npm_or_nidn')
            ->where('posko_id', $poskoId)
            ->orderByDesc('date')
            ->get();

        $daftarLogbook = Logbook::query()
            ->with('user:id,name,npm_or_nidn')
            ->where('posko_id', $poskoId)
            ->orderByDesc('date')
            ->get();

        $pdf = Pdf::loadView('pdf.monitoring-dpl', [
            'posko' => $posko,
            'dataPresensi' => $dataPresensi,
            'daftarLogbook' => $daftarLogbook,
            'tanggalCetak' => now()->format('d/m/Y H:i'),
        ]);

        return $pdf->download("monitoring-dpl-posko-{$posko->id}.pdf");
    }
}
