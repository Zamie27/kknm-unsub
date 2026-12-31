<?php

namespace Tests\Feature;

use App\Models\CustomRole;
use App\Models\PoskoSetting;
use App\Models\User;
use Database\Seeders\CustomRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutentikasiPeranTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CustomRoleSeeder::class);
    }

    public function test_registrasi_publik_dinonaktifkan(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_akun_nonaktif_dikeluarkan_saat_akses_dasbor(): void
    {
        $roleMhs = CustomRole::query()->where('name', CustomRole::MAHASISWA)->firstOrFail();
        $user = User::factory()->create([
            'custom_role_id' => $roleMhs->id,
            'is_verified' => false,
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_mahasiswa_tidak_bisa_akses_rute_khusus_admin_dan_dpl(): void
    {
        $roleMhs = CustomRole::query()->where('name', CustomRole::MAHASISWA)->firstOrFail();
        $posko = PoskoSetting::query()->create([
            'nama_posko' => 'Posko Uji',
            'desa' => 'Cibogo',
            'kecamatan' => 'Cibogo',
            'latitude' => -6.5715,
            'longitude' => 107.7587,
        ]);

        $mahasiswa = User::factory()->create([
            'custom_role_id' => $roleMhs->id,
            'posko_id' => $posko->id,
            'is_verified' => true,
        ]);

        $this->actingAs($mahasiswa)->get(route('pengaturanPosko.tampilkan'))->assertForbidden();
        $this->actingAs($mahasiswa)->get(route('kelolaAnggota.tampilkan'))->assertForbidden();
        $this->actingAs($mahasiswa)->get(route('monitoringDpl.tampilkan'))->assertForbidden();
        $this->actingAs($mahasiswa)->get(route('presensiGeofencing.tampilkanQr'))->assertForbidden();
        $this->actingAs($mahasiswa)->get(route('presensiGeofencing.tampilkan'))->assertOk();
    }

    public function test_dpl_bisa_akses_monitoring_tetapi_tidak_rute_admin(): void
    {
        $roleDpl = CustomRole::query()->where('name', CustomRole::DPL)->firstOrFail();
        $dpl = User::factory()->create([
            'custom_role_id' => $roleDpl->id,
            'is_verified' => true,
        ]);

        $this->actingAs($dpl)->get(route('monitoringDpl.tampilkan'))->assertOk();
        $this->actingAs($dpl)->get(route('kelolaAnggota.tampilkan'))->assertForbidden();
        $this->actingAs($dpl)->get(route('kelolaLogbook.tampilkan'))->assertForbidden();
        $this->actingAs($dpl)->get(route('presensiGeofencing.tampilkanQr'))->assertOk();
    }
}
