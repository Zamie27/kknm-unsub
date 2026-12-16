<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\PoskoSetting;
use App\Models\QrToken;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LayananPresensi
{
    public const MASA_BERLAKU_QR_DETIK = 30;

    public const MASA_BERLAKU_PASSKEY_DETIK = 120;

    public function __construct(
        private readonly LayananHaversine $haversine,
    ) {}

    public function buatTokenQr(PoskoSetting $posko, User $pembuat, string $tipe): QrToken
    {
        QrToken::query()
            ->where('posko_id', $posko->id)
            ->where('type', $tipe)
            ->where('expires_at', '<', now())
            ->delete();

        return QrToken::query()->create([
            'posko_id' => $posko->id,
            'token' => (string) Str::uuid(),
            'type' => $tipe,
            'expires_at' => now()->addSeconds(self::MASA_BERLAKU_QR_DETIK),
            'created_by' => $pembuat->id,
        ]);
    }

    /**
     * @param  array{token: string, tipe: string, latitude: float, longitude: float, akurasi_meter: float, device_id: string}  $data
     */
    public function prosesPresensi(User $user, array $data, Request $request): Attendance
    {
        $user->loadMissing(['customRole', 'posko']);

        if (! $user->is_verified) {
            throw ValidationException::withMessages([
                'token' => 'Akun Anda tidak aktif. Hubungi Administrator Posko.',
            ]);
        }

        if ($user->adalahDpl()) {
            throw ValidationException::withMessages([
                'token' => 'Peran DPL tidak melakukan presensi mahasiswa.',
            ]);
        }

        $posko = $user->posko;
        if (! $posko) {
            throw ValidationException::withMessages([
                'token' => 'Akun Anda belum terhubung ke posko mana pun.',
            ]);
        }

        $sekarang = now();
        $tanggalHariIni = $sekarang->toDateString();
        $tipe = $data['tipe'];

        // 1. Validasi jendela waktu presensi ("minim jeda")
        $this->validasiJendelaWaktu($posko, $sekarang, $tipe);

        // 2. Validasi Dynamic QR Token (UUID v4, 30 detik, cocok posko & tipe)
        $qrToken = QrToken::query()
            ->where('token', $data['token'])
            ->first();

        if (! $qrToken) {
            throw ValidationException::withMessages([
                'token' => 'Token QR tidak valid atau palsu.',
            ]);
        }

        if ($qrToken->posko_id !== $posko->id) {
            throw ValidationException::withMessages([
                'token' => 'Token QR bukan milik posko Anda.',
            ]);
        }

        if ($qrToken->type !== $tipe) {
            throw ValidationException::withMessages([
                'token' => "Token QR ini khusus untuk presensi {$qrToken->type}, bukan {$tipe}.",
            ]);
        }

        if ($qrToken->expires_at->isPast()) {
            throw ValidationException::withMessages([
                'token' => 'Token QR sudah kedaluwarsa. Silakan pindai QR terbaru di posko.',
            ]);
        }

        // 3. Validasi akurasi GPS (tolak nilai 0 mencurigakan atau terlalu kasar)
        $akurasi = (float) $data['akurasi_meter'];
        if ($akurasi <= 0.0 || $akurasi > (float) $posko->batas_akurasi_gps_meter) {
            throw ValidationException::withMessages([
                'akurasi_meter' => "Akurasi GPS ({$akurasi}m) tidak memenuhi syarat (harus > 0m dan <= {$posko->batas_akurasi_gps_meter}m).",
            ]);
        }

        // 4. Validasi Geofencing (Rumus Haversine — BVA: <= radius diterima, > radius ditolak)
        $jarak = $this->haversine->hitungJarakMeter(
            (float) $data['latitude'],
            (float) $data['longitude'],
            (float) $posko->latitude,
            (float) $posko->longitude,
        );

        if ($jarak > (float) $posko->radius_meter) {
            throw ValidationException::withMessages([
                'latitude' => "Posisi Anda berada di luar radius posko ({$jarak}m dari batas {$posko->radius_meter}m).",
            ]);
        }

        // 5. Validasi pengikatan perangkat (anti titip login)
        $deviceId = trim($data['device_id']);
        $perangkatDipakaiAkunLain = Attendance::query()
            ->whereDate('date', $tanggalHariIni)
            ->where('device_id', $deviceId)
            ->where('user_id', '!=', $user->id)
            ->exists();

        if ($perangkatDipakaiAkunLain) {
            throw ValidationException::withMessages([
                'device_id' => 'Perangkat ini sudah digunakan presensi oleh akun lain hari ini.',
            ]);
        }

        if ($user->device_id !== null && $user->device_id !== $deviceId) {
            throw ValidationException::withMessages([
                'device_id' => 'Perangkat tidak sesuai dengan perangkat terdaftar akun Anda. Hubungi admin untuk reset perangkat.',
            ]);
        }

        // 6. Validasi lapisan Passkey (WebAuthn)
        $punyaPasskey = $user->passkeys()->exists();
        $passkeyVerified = false;
        $confirmedAt = $request->session()->get('auth.password_confirmed_at');
        $konfirmasiBaru = is_int($confirmedAt) && (time() - $confirmedAt) <= self::MASA_BERLAKU_PASSKEY_DETIK;

        if ($punyaPasskey || $posko->wajib_passkey) {
            if (! $punyaPasskey) {
                throw ValidationException::withMessages([
                    'passkey' => 'Posko mewajibkan Passkey. Daftarkan Passkey di Pengaturan Keamanan terlebih dahulu.',
                ]);
            }

            if (! $konfirmasiBaru) {
                throw ValidationException::withMessages([
                    'passkey' => 'Konfirmasi Passkey perangkat diperlukan sebelum mengirim presensi.',
                ]);
            }

            $passkeyVerified = true;
        }

        return DB::transaction(function () use ($user, $posko, $qrToken, $data, $tanggalHariIni, $sekarang, $tipe, $jarak, $akurasi, $deviceId, $passkeyVerified): Attendance {
            if ($user->device_id === null) {
                $user->forceFill(['device_id' => $deviceId])->save();
            }

            $existing = Attendance::query()
                ->where('user_id', $user->id)
                ->whereDate('date', $tanggalHariIni)
                ->lockForUpdate()
                ->first();

            if ($tipe === 'masuk') {
                if ($existing && $existing->check_in_at !== null) {
                    throw ValidationException::withMessages([
                        'tipe' => 'Anda sudah melakukan presensi masuk hari ini.',
                    ]);
                }

                $batasMasuk = Carbon::parse($tanggalHariIni.' '.$posko->jam_masuk);
                $status = $sekarang->greaterThan($batasMasuk) ? 'terlambat' : 'hadir';

                return Attendance::query()->create([
                    'user_id' => $user->id,
                    'posko_id' => $posko->id,
                    'date' => $tanggalHariIni,
                    'check_in_at' => $sekarang,
                    'latitude' => (float) $data['latitude'],
                    'longitude' => (float) $data['longitude'],
                    'distance_meter' => $jarak,
                    'akurasi_meter' => $akurasi,
                    'device_id' => $deviceId,
                    'passkey_verified' => $passkeyVerified,
                    'qr_token_id' => $qrToken->id,
                    'status' => $status,
                ]);
            }

            if (! $existing || $existing->check_in_at === null) {
                throw ValidationException::withMessages([
                    'tipe' => 'Anda belum melakukan presensi masuk hari ini.',
                ]);
            }

            if ($existing->check_out_at !== null) {
                throw ValidationException::withMessages([
                    'tipe' => 'Anda sudah melakukan presensi pulang hari ini.',
                ]);
            }

            $existing->update([
                'check_out_at' => $sekarang,
                'latitude' => (float) $data['latitude'],
                'longitude' => (float) $data['longitude'],
                'distance_meter' => $jarak,
                'akurasi_meter' => $akurasi,
                'passkey_verified' => $existing->passkey_verified || $passkeyVerified,
                'qr_token_id' => $qrToken->id,
            ]);

            return $existing->refresh();
        });
    }

    private function validasiJendelaWaktu(PoskoSetting $posko, CarbonInterface $sekarang, string $tipe): void
    {
        $tanggal = $sekarang->toDateString();

        if ($tipe === 'masuk') {
            $jamMasuk = Carbon::parse($tanggal.' '.$posko->jam_masuk);
            $mulai = $jamMasuk->copy()->subMinutes($posko->toleransi_masuk_sebelum_menit);
            $selesai = $jamMasuk->copy()->addMinutes($posko->toleransi_masuk_sesudah_menit);

            if ($sekarang->lessThan($mulai) || $sekarang->greaterThan($selesai)) {
                throw ValidationException::withMessages([
                    'tipe' => "Presensi masuk hanya dibuka pukul {$mulai->format('H:i')}–{$selesai->format('H:i')}.",
                ]);
            }

            return;
        }

        $jamPulang = Carbon::parse($tanggal.' '.$posko->jam_pulang);
        $selesaiPulang = $jamPulang->copy()->addMinutes($posko->toleransi_pulang_sesudah_menit);

        if ($sekarang->lessThan($jamPulang) || $sekarang->greaterThan($selesaiPulang)) {
            throw ValidationException::withMessages([
                'tipe' => "Presensi pulang hanya dibuka pukul {$jamPulang->format('H:i')}–{$selesaiPulang->format('H:i')}.",
            ]);
        }
    }
}
