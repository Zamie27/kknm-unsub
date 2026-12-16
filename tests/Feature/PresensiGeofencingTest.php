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
use Tests\TestCase;

class PresensiGeofencingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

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
        $roleMhs = CustomRole::query()->where('name', CustomRole::MAHASISWA)->firstOrFail();

        $this->posko = PoskoSetting::query()->create([
            'nama_posko' => 'Posko Uji Geofencing',
            'desa' => 'Cibogo',
            'kecamatan' => 'Cibogo',
            'latitude' => -6.5715,
            'longitude' => 107.7587,
            'radius_meter' => 50,
            'jam_masuk' => '08:00:00',
            'jam_pulang' => '16:00:00',
            'toleransi_masuk_sebelum_menit' => 15,
            'toleransi_masuk_sesudah_menit' => 30,
            'toleransi_pulang_sesudah_menit' => 30,
            'batas_akurasi_gps_meter' => 100,
            'wajib_passkey' => false,
        ]);

        $this->admin = User::factory()->create([
            'custom_role_id' => $roleAdmin->id,
            'posko_id' => $this->posko->id,
        ]);

        $this->mahasiswa = User::factory()->create([
            'custom_role_id' => $roleMhs->id,
            'posko_id' => $this->posko->id,
        ]);

        $this->mahasiswa2 = User::factory()->create([
            'custom_role_id' => $roleMhs->id,
            'posko_id' => $this->posko->id,
        ]);
    }

    private function buatTokenAktif(string $tipe = 'masuk'): QrToken
    {
        return QrToken::query()->create([
            'posko_id' => $this->posko->id,
            'token' => Str::uuid()->toString(),
            'type' => $tipe,
            'expires_at' => now()->addSeconds(30),
            'created_by' => $this->admin->id,
        ]);
    }

    public function test_bva_presensi_jarak_49m_dan_50m_berhasil_sedangkan_51m_ditolak(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-16 08:00:00'));

        // BVA 51m -> Ditolak
        $token51 = $this->buatTokenAktif('masuk');
        $this->actingAs($this->mahasiswa)
            ->post(route('presensiGeofencing.simpan'), [
                'token' => $token51->token,
                'tipe' => 'masuk',
                'latitude' => $this->posko->latitude + (51 / $this->meterPerDerajat),
                'longitude' => $this->posko->longitude,
                'akurasi_meter' => 15,
                'device_id' => 'device-mhs-1-uuid',
            ])
            ->assertSessionHasErrors('latitude');

        // BVA 49m -> Diterima
        $token49 = $this->buatTokenAktif('masuk');
        $this->actingAs($this->mahasiswa)
            ->post(route('presensiGeofencing.simpan'), [
                'token' => $token49->token,
                'tipe' => 'masuk',
                'latitude' => $this->posko->latitude + (49 / $this->meterPerDerajat),
                'longitude' => $this->posko->longitude,
                'akurasi_meter' => 12,
                'device_id' => 'device-mhs-1-uuid',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('presensiGeofencing.tampilkan'));

        // BVA tepat 50m -> Diterima untuk mahasiswa kedua
        $token50 = $this->buatTokenAktif('masuk');
        $this->actingAs($this->mahasiswa2)
            ->post(route('presensiGeofencing.simpan'), [
                'token' => $token50->token,
                'tipe' => 'masuk',
                'latitude' => $this->posko->latitude + (49.95 / $this->meterPerDerajat),
                'longitude' => $this->posko->longitude,
                'akurasi_meter' => 10,
                'device_id' => 'device-mhs-2-uuid',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('attendances', 2);
    }

    public function test_anti_fraud_qr_kedaluwarsa_akurasi_gps_jendela_waktu_dan_titip_perangkat(): void
    {
        // 1. Di luar jendela waktu (06:00, sebelum 07:45) -> Ditolak
        Carbon::setTestNow(Carbon::parse('2026-12-16 06:00:00'));
        $tokenPagi = $this->buatTokenAktif('masuk');
        $this->actingAs($this->mahasiswa)
            ->post(route('presensiGeofencing.simpan'), [
                'token' => $tokenPagi->token,
                'tipe' => 'masuk',
                'latitude' => $this->posko->latitude,
                'longitude' => $this->posko->longitude,
                'akurasi_meter' => 10,
                'device_id' => 'device-mhs-1-uuid',
            ])
            ->assertSessionHasErrors('tipe');

        // 2. Dalam jendela waktu, tetapi QR kedaluwarsa -> Ditolak
        Carbon::setTestNow(Carbon::parse('2026-12-16 08:05:00'));
        $tokenExpired = QrToken::query()->create([
            'posko_id' => $this->posko->id,
            'token' => Str::uuid()->toString(),
            'type' => 'masuk',
            'expires_at' => now()->subSeconds(5),
            'created_by' => $this->admin->id,
        ]);

        $this->actingAs($this->mahasiswa)
            ->post(route('presensiGeofencing.simpan'), [
                'token' => $tokenExpired->token,
                'tipe' => 'masuk',
                'latitude' => $this->posko->latitude,
                'longitude' => $this->posko->longitude,
                'akurasi_meter' => 10,
                'device_id' => 'device-mhs-1-uuid',
            ])
            ->assertSessionHasErrors('token');

        // 3. Akurasi GPS terlalu buruk (>100m) -> Ditolak
        $tokenValid = $this->buatTokenAktif('masuk');
        $this->actingAs($this->mahasiswa)
            ->post(route('presensiGeofencing.simpan'), [
                'token' => $tokenValid->token,
                'tipe' => 'masuk',
                'latitude' => $this->posko->latitude,
                'longitude' => $this->posko->longitude,
                'akurasi_meter' => 250,
                'device_id' => 'device-mhs-1-uuid',
            ])
            ->assertSessionHasErrors('akurasi_meter');

        // 4. Mahasiswa 1 presensi sah dengan device-shared-001
        $this->actingAs($this->mahasiswa)
            ->post(route('presensiGeofencing.simpan'), [
                'token' => $tokenValid->token,
                'tipe' => 'masuk',
                'latitude' => $this->posko->latitude,
                'longitude' => $this->posko->longitude,
                'akurasi_meter' => 10,
                'device_id' => 'device-shared-001',
            ])
            ->assertSessionHasNoErrors();

        // 5. Mahasiswa 2 mencoba numpang perangkat yang sama di hari yang sama -> Ditolak!
        $this->actingAs($this->mahasiswa2)
            ->post(route('presensiGeofencing.simpan'), [
                'token' => $tokenValid->token,
                'tipe' => 'masuk',
                'latitude' => $this->posko->latitude,
                'longitude' => $this->posko->longitude,
                'akurasi_meter' => 10,
                'device_id' => 'device-shared-001',
            ])
            ->assertSessionHasErrors('device_id');
    }

    public function test_kewajiban_passkey_saat_diaktifkan_dan_ekspor_pdf(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-16 08:00:00'));
        $this->posko->update(['wajib_passkey' => true]);
        $token = $this->buatTokenAktif('masuk');

        // 1. Belum punya passkey -> Ditolak dengan error passkey
        $this->actingAs($this->mahasiswa)
            ->post(route('presensiGeofencing.simpan'), [
                'token' => $token->token,
                'tipe' => 'masuk',
                'latitude' => $this->posko->latitude,
                'longitude' => $this->posko->longitude,
                'akurasi_meter' => 10,
                'device_id' => 'device-passkey-001',
            ])
            ->assertSessionHasErrors('passkey');

        // Daftarkan passkey untuk mahasiswa
        $this->mahasiswa->passkeys()->create([
            'name' => 'HP Mahasiswa',
            'credential_id' => 'cred-uji-123456',
            'credential' => ['publicKey' => 'dummy'],
        ]);

        // 2. Sudah punya passkey, tetapi belum konfirmasi baru -> Ditolak
        $this->actingAs($this->mahasiswa)
            ->post(route('presensiGeofencing.simpan'), [
                'token' => $token->token,
                'tipe' => 'masuk',
                'latitude' => $this->posko->latitude,
                'longitude' => $this->posko->longitude,
                'akurasi_meter' => 10,
                'device_id' => 'device-passkey-001',
            ])
            ->assertSessionHasErrors('passkey');

        // 3. Dengan sesi passkey terkonfirmasi (< 120 detik) -> Diterima
        $this->actingAs($this->mahasiswa)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->post(route('presensiGeofencing.simpan'), [
                'token' => $token->token,
                'tipe' => 'masuk',
                'latitude' => $this->posko->latitude,
                'longitude' => $this->posko->longitude,
                'akurasi_meter' => 10,
                'device_id' => 'device-passkey-001',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('attendances', [
            'user_id' => $this->mahasiswa->id,
            'passkey_verified' => true,
        ]);

        // Admin membuat token QR via JSON API
        $this->actingAs($this->admin)
            ->postJson(route('presensiGeofencing.buatTokenQr'), [
                'posko_id' => $this->posko->id,
                'tipe' => 'pulang',
            ])
            ->assertOk()
            ->assertJsonStructure(['token', 'tipe', 'expires_at', 'sisa_detik', 'url_fallback']);

        // Ekspor PDF rekap presensi
        $this->actingAs($this->mahasiswa)
            ->get(route('presensiGeofencing.eksporPdf'))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }
}
