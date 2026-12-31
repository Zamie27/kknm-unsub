<?php

namespace Tests\Feature;

use App\Models\CustomRole;
use App\Models\PoskoSetting;
use App\Models\QrToken;
use App\Models\User;
use Database\Seeders\CustomRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PresensiGeofencingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $dpl;

    private User $mahasiswa;

    private User $mahasiswa2;

    private PoskoSetting $posko;

    private float $meterPerDerajat;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CustomRoleSeeder::class);
        $this->meterPerDerajat = (M_PI / 180) * 6371000;

        $roleAdmin = CustomRole::query()->where('name', CustomRole::ADMIN)->firstOrFail();
        $roleDpl = CustomRole::query()->where('name', CustomRole::DPL)->firstOrFail();
        $roleMhs = CustomRole::query()->where('name', CustomRole::MAHASISWA)->firstOrFail();

        $this->dpl = User::factory()->create([
            'custom_role_id' => $roleDpl->id,
            'is_verified' => true,
        ]);

        // Jendela absen: masuk 06:00-09:00, pulang 19:00-22:00
        $this->posko = PoskoSetting::query()->create([
            'dpl_id' => $this->dpl->id,
            'nama_posko' => 'Posko Uji Geofencing',
            'desa' => 'Cibogo',
            'kecamatan' => 'Cibogo',
            'latitude' => -6.5715,
            'longitude' => 107.7587,
            'radius_meter' => 50,
            'jam_masuk' => '08:00:00',
            'jam_pulang' => '19:00:00',
            'toleransi_masuk_sebelum_menit' => 120,
            'toleransi_masuk_sesudah_menit' => 60,
            'toleransi_pulang_sesudah_menit' => 180,
            'batas_akurasi_gps_meter' => 100,
            'wajib_passkey' => false,
        ]);

        $this->admin = User::factory()->create([
            'custom_role_id' => $roleAdmin->id,
            'posko_id' => $this->posko->id,
            'is_verified' => true,
        ]);

        $this->mahasiswa = User::factory()->create([
            'custom_role_id' => $roleMhs->id,
            'posko_id' => $this->posko->id,
            'is_verified' => true,
        ]);

        $this->mahasiswa2 = User::factory()->create([
            'custom_role_id' => $roleMhs->id,
            'posko_id' => $this->posko->id,
            'is_verified' => true,
        ]);
    }

    private function buatQr(User $penerbit, string $beritaAcara = 'Penerbitan awal QR presensi posko.'): QrToken
    {
        return QrToken::query()->create([
            'posko_id' => $this->posko->id,
            'token' => Str::uuid()->toString(),
            'type' => 'statis',
            'berita_acara' => $beritaAcara,
            'created_by' => $penerbit->id,
        ]);
    }

    /**
     * @param  array<string, mixed>  $override
     */
    private function kirimPresensi(User $user, array $override = [], ?string $kunciError = null): void
    {
        $response = $this->actingAs($user)->post(route('presensiGeofencing.simpan'), array_merge([
            'token' => '',
            'tipe' => 'masuk',
            'latitude' => $this->posko->latitude,
            'longitude' => $this->posko->longitude,
            'akurasi_meter' => 10,
            'device_id' => 'device-'.$user->id,
        ], $override));

        if ($kunciError === null) {
            $response->assertSessionHasNoErrors();
            $response->assertRedirect(route('presensiGeofencing.tampilkan'));

            return;
        }

        $response->assertSessionHasErrors($kunciError);
    }

    public function test_bva_presensi_jarak_49m_dan_50m_berhasil_sedangkan_51m_ditolak(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-16 08:00:00'));
        $qr = $this->buatQr($this->admin);

        // BVA 51m -> Ditolak
        $this->kirimPresensi($this->mahasiswa, [
            'token' => $qr->token,
            'latitude' => $this->posko->latitude + (51 / $this->meterPerDerajat),
        ], 'latitude');

        // BVA 49m -> Diterima
        $this->kirimPresensi($this->mahasiswa, [
            'token' => $qr->token,
            'latitude' => $this->posko->latitude + (49 / $this->meterPerDerajat),
        ]);

        // BVA tepat 50m -> Diterima untuk mahasiswa kedua
        $this->kirimPresensi($this->mahasiswa2, [
            'token' => $qr->token,
            'latitude' => $this->posko->latitude + (49.95 / $this->meterPerDerajat),
        ]);

        $this->assertDatabaseCount('attendances', 2);
    }

    public function test_jendela_waktu_qr_statis_dan_titip_perangkat(): void
    {
        $qr = $this->buatQr($this->admin);

        // 1. Jendela masuk 06:00-09:00
        Carbon::setTestNow(Carbon::parse('2026-12-16 05:59:00'));
        $this->kirimPresensi($this->mahasiswa, ['token' => $qr->token], 'tipe');

        Carbon::setTestNow(Carbon::parse('2026-12-16 09:01:00'));
        $this->kirimPresensi($this->mahasiswa, ['token' => $qr->token], 'tipe');

        // 2. Jendela pulang 19:00-22:00
        Carbon::setTestNow(Carbon::parse('2026-12-16 18:59:00'));
        $this->kirimPresensi($this->mahasiswa, ['token' => $qr->token, 'tipe' => 'pulang'], 'tipe');

        Carbon::setTestNow(Carbon::parse('2026-12-16 22:01:00'));
        $this->kirimPresensi($this->mahasiswa, ['token' => $qr->token, 'tipe' => 'pulang'], 'tipe');

        // 3. Token QR palsu -> Ditolak
        Carbon::setTestNow(Carbon::parse('2026-12-16 06:30:00'));
        $this->kirimPresensi($this->mahasiswa, ['token' => (string) Str::uuid()], 'token');

        // 4. QR diperbarui lewat berita acara -> QR lama langsung tidak berlaku
        $qrBaru = $this->buatQr($this->admin, 'QR lama rusak terkena air, diterbitkan QR pengganti.');
        $this->kirimPresensi($this->mahasiswa, ['token' => $qr->token], 'token');

        // 5. Akurasi GPS terlalu buruk (>100m) -> Ditolak
        $this->kirimPresensi($this->mahasiswa, [
            'token' => $qrBaru->token,
            'akurasi_meter' => 250,
        ], 'akurasi_meter');

        // 6. Presensi masuk sah -> HP yang dipakai terikat sebagai perangkat presensi
        $this->kirimPresensi($this->mahasiswa, ['token' => $qrBaru->token]);
        $this->assertSame('device-'.$this->mahasiswa->id, $this->mahasiswa->refresh()->device_id);

        // 7. Akun lain memakai perangkat yang sama di hari yang sama -> Ditolak
        $this->kirimPresensi($this->mahasiswa2, [
            'token' => $qrBaru->token,
            'device_id' => 'device-'.$this->mahasiswa->id,
        ], 'device_id');

        // 8. Presensi dari perangkat lain (mis. laptop) -> Ditolak
        Carbon::setTestNow(Carbon::parse('2026-12-16 19:30:00'));
        $this->kirimPresensi($this->mahasiswa, [
            'token' => $qrBaru->token,
            'tipe' => 'pulang',
            'device_id' => 'laptop-mhs-1',
        ], 'device_id');

        // HP terdaftar -> presensi pulang sah
        $this->kirimPresensi($this->mahasiswa, [
            'token' => $qrBaru->token,
            'tipe' => 'pulang',
        ]);
    }

    public function test_token_qr_dinamis_lama_tidak_dianggap_qr_aktif(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-16 08:00:00'));

        $qrLama = QrToken::query()->create([
            'posko_id' => $this->posko->id,
            'token' => Str::uuid()->toString(),
            'type' => 'masuk',
            'expires_at' => now()->addSeconds(30),
            'created_by' => $this->admin->id,
        ]);

        // Token dinamis lama tidak boleh dipakai presensi
        $this->kirimPresensi($this->mahasiswa, ['token' => $qrLama->token], 'token');

        // Halaman QR posko menganggap posko belum punya QR statis
        $this->actingAs($this->admin)
            ->get(route('presensiGeofencing.tampilkanQr'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('presensiGeofencing/HalamanTampilQr')
                ->where('qrAktif', null),
            );
    }

    public function test_kewajiban_passkey_ekspor_pdf_dan_penerbitan_qr_oleh_dpl(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-16 08:00:00'));
        $this->posko->update(['wajib_passkey' => true]);
        $qr = $this->buatQr($this->admin);

        // 1. Posko mewajibkan passkey tetapi akun belum punya passkey -> Ditolak
        $this->kirimPresensi($this->mahasiswa, ['token' => $qr->token], 'passkey');

        $this->mahasiswa->passkeys()->create([
            'name' => 'HP Mahasiswa',
            'credential_id' => 'cred-uji-123456',
            'credential' => ['publicKey' => 'dummy'],
        ]);

        // 2. Sudah punya passkey tetapi belum konfirmasi baru -> Ditolak
        $this->kirimPresensi($this->mahasiswa, ['token' => $qr->token], 'passkey');

        // 3. Sesi passkey terkonfirmasi (< 120 detik) -> Diterima
        $this->actingAs($this->mahasiswa)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->post(route('presensiGeofencing.simpan'), [
                'token' => $qr->token,
                'tipe' => 'masuk',
                'latitude' => $this->posko->latitude,
                'longitude' => $this->posko->longitude,
                'akurasi_meter' => 10,
                'device_id' => 'device-'.$this->mahasiswa->id,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('attendances', [
            'user_id' => $this->mahasiswa->id,
            'passkey_verified' => true,
        ]);

        // 4. DPL menerbitkan QR baru untuk posko binaannya (wajib berita acara)
        $this->actingAs($this->dpl)
            ->post(route('presensiGeofencing.terbitkanQr'), [
                'posko_id' => $this->posko->id,
                'berita_acara' => 'QR lama rusak karena terkena air hujan.',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $qrBaru = QrToken::query()->where('posko_id', $this->posko->id)->orderByDesc('id')->firstOrFail();
        $this->assertNotSame($qr->token, $qrBaru->token);
        $this->assertSame('QR lama rusak karena terkena air hujan.', $qrBaru->berita_acara);

        // 5. Berita acara wajib diisi (minimal 10 karakter)
        $this->actingAs($this->dpl)
            ->post(route('presensiGeofencing.terbitkanQr'), [
                'posko_id' => $this->posko->id,
                'berita_acara' => 'pendek',
            ])
            ->assertSessionHasErrors('berita_acara');

        // 6. DPL tidak boleh menerbitkan QR posko yang bukan binaannya
        $poskoLain = PoskoSetting::query()->create([
            'nama_posko' => 'Posko Bukan Binaan',
            'desa' => 'Cijambe',
            'kecamatan' => 'Cijambe',
            'latitude' => -6.6121,
            'longitude' => 107.7654,
        ]);

        $this->actingAs($this->dpl)
            ->post(route('presensiGeofencing.terbitkanQr'), [
                'posko_id' => $poskoLain->id,
                'berita_acara' => 'Coba terbitkan QR untuk posko bukan binaan.',
            ])
            ->assertForbidden();

        // 7. Mahasiswa tidak boleh membuka halaman QR posko
        $this->actingAs($this->mahasiswa)
            ->get(route('presensiGeofencing.tampilkanQr'))
            ->assertForbidden();

        // 8. Ekspor PDF rekap presensi
        $this->actingAs($this->mahasiswa)
            ->get(route('presensiGeofencing.eksporPdf'))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }
}
