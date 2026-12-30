<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanPresensiRequest;
use App\Models\Attendance;
use App\Models\PoskoSetting;
use App\Services\LayananPresensi;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class PresensiGeofencingController extends Controller
{
    public function __construct(
        private readonly LayananPresensi $layananPresensi,
    ) {}

    public function tampilkan(Request $request): Response
    {
        $user = $request->user();
        abort_if(! $user, 403);

        $pengaturanPosko = $user->posko_id ? PoskoSetting::query()->find($user->posko_id) : null;

        $presensiHariIni = Attendance::query()
            ->where('user_id', $user->id)
            ->padaTanggal(now()->toDateString())
            ->first();

        $riwayatPresensi = Attendance::query()
            ->where('user_id', $user->id)
            ->orderByDesc('date')
            ->limit(30)
            ->get();

        $confirmedAt = $request->session()->get('auth.password_confirmed_at');
        $passkeyTerkonfirmasi = is_int($confirmedAt) && (time() - $confirmedAt) <= LayananPresensi::MASA_BERLAKU_PASSKEY_DETIK;

        return Inertia::render('presensiGeofencing/HalamanPresensi', [
            'pengaturanPosko' => $pengaturanPosko,
            'presensiHariIni' => $presensiHariIni,
            'riwayatPresensi' => $riwayatPresensi,
            'tokenAwal' => $request->string('token')->toString() ?: null,
            'tipeAwal' => $request->string('tipe')->toString() ?: 'masuk',
            'perangkatTerdaftar' => $user->device_id,
            'punyaPasskey' => $user->passkeys()->exists(),
            'passkeyTerkonfirmasi' => $passkeyTerkonfirmasi,
        ]);
    }

    public function tampilkanQr(Request $request): Response
    {
        $user = $request->user();
        abort_if(! $user, 403);

        $daftarPosko = PoskoSetting::query()
            ->orderBy('nama_posko')
            ->get(['id', 'nama_posko', 'desa', 'radius_meter', 'jam_masuk', 'jam_pulang']);

        $poskoId = $request->integer('posko_id') ?: ($user->posko_id ?? $daftarPosko->first()?->id);
        $poskoAktif = $poskoId ? $daftarPosko->firstWhere('id', $poskoId) : null;

        return Inertia::render('presensiGeofencing/HalamanTampilQr', [
            'daftarPosko' => $daftarPosko,
            'poskoAktif' => $poskoAktif,
            'masaBerlakuDetik' => LayananPresensi::MASA_BERLAKU_QR_DETIK,
        ]);
    }

    public function buatTokenQr(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_if(! $user, 403);

        $validated = $request->validate([
            'posko_id' => ['required', 'integer', 'exists:posko_settings,id'],
            'tipe' => ['required', 'string', 'in:masuk,pulang'],
        ]);

        $posko = PoskoSetting::query()->findOrFail((int) $validated['posko_id']);
        $qrToken = $this->layananPresensi->buatTokenQr($posko, $user, $validated['tipe']);

        return response()->json([
            'token' => $qrToken->token,
            'tipe' => $qrToken->type,
            'expires_at' => $qrToken->expires_at->toIso8601String(),
            'sisa_detik' => LayananPresensi::MASA_BERLAKU_QR_DETIK,
            'url_fallback' => route('presensiGeofencing.tampilkan', [
                'token' => $qrToken->token,
                'tipe' => $qrToken->type,
            ]),
        ]);
    }

    public function simpan(SimpanPresensiRequest $request): RedirectResponse
    {
        $user = $request->user();
        abort_if(! $user, 403);

        /** @var array{token: string, tipe: string, latitude: float, longitude: float, akurasi_meter: float, device_id: string} $data */
        $data = $request->validated();

        $attendance = $this->layananPresensi->prosesPresensi($user, $data, $request);

        $pesan = $data['tipe'] === 'masuk'
            ? "Presensi masuk berhasil dicatat (jarak {$attendance->distance_meter}m, status: {$attendance->status})."
            : "Presensi pulang berhasil dicatat (jarak {$attendance->distance_meter}m).";

        return redirect()->route('presensiGeofencing.tampilkan')->with('sukses', $pesan);
    }

    public function eksporPdf(Request $request): HttpResponse
    {
        $user = $request->user();
        abort_if(! $user, 403);

        $poskoIds = $user->daftarPoskoIdYangDiakses();
        $poskoId = $request->integer('posko_id') ?: ($user->posko_id ?? ($poskoIds[0] ?? null));

        if ($poskoId && ! in_array($poskoId, $poskoIds, true)) {
            abort(403, 'Tidak memiliki akses ke posko ini.');
        }

        $query = Attendance::query()
            ->with(['user:id,name,npm_or_nidn', 'posko:id,nama_posko'])
            ->orderByDesc('date')
            ->orderBy('user_id');

        if ($user->adalahMahasiswa()) {
            $query->where('user_id', $user->id);
        } elseif ($poskoId) {
            $query->where('posko_id', $poskoId);
        } else {
            $query->whereIn('posko_id', $poskoIds);
        }

        $dataPresensi = $query->get();
        $posko = $poskoId ? PoskoSetting::query()->find($poskoId) : null;

        $pdf = Pdf::loadView('pdf.rekap-presensi', [
            'dataPresensi' => $dataPresensi,
            'posko' => $posko,
            'tanggalCetak' => now()->format('d/m/Y H:i'),
        ]);

        return $pdf->download('rekap-presensi-kknm.pdf');
    }
}
