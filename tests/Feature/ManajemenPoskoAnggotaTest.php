<?php

namespace Tests\Feature;

use App\Models\CustomRole;
use App\Models\PoskoSetting;
use App\Models\User;
use Database\Seeders\CustomRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManajemenPoskoAnggotaTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CustomRoleSeeder::class);
        $roleAdmin = CustomRole::query()->where('name', CustomRole::ADMIN)->firstOrFail();
        $this->admin = User::factory()->create([
            'custom_role_id' => $roleAdmin->id,
            'is_verified' => true,
        ]);
    }

    public function test_admin_dapat_membuat_posko_divisi_dan_anggota_serta_reset_perangkat(): void
    {
        $roleDpl = CustomRole::query()->where('name', CustomRole::DPL)->firstOrFail();
        $roleMhs = CustomRole::query()->where('name', CustomRole::MAHASISWA)->firstOrFail();

        $dpl = User::factory()->create(['custom_role_id' => $roleDpl->id]);

        $this->actingAs($this->admin)
            ->post(route('pengaturanPosko.simpan'), [
                'dpl_id' => $dpl->id,
                'nama_posko' => 'Posko 10 Dawuan',
                'desa' => 'Dawuan Kidul',
                'kecamatan' => 'Dawuan',
                'latitude' => -6.5512,
                'longitude' => 107.7211,
                'radius_meter' => 50,
                'jam_masuk' => '08:00',
                'jam_pulang' => '16:00',
                'toleransi_masuk_sebelum_menit' => 15,
                'toleransi_masuk_sesudah_menit' => 30,
                'toleransi_pulang_sesudah_menit' => 30,
                'batas_akurasi_gps_meter' => 100,
                'wajib_passkey' => false,
            ])
            ->assertRedirect();

        $posko = PoskoSetting::query()->where('nama_posko', 'Posko 10 Dawuan')->firstOrFail();

        $this->actingAs($this->admin)
            ->post(route('kelolaDivisi.simpan'), [
                'posko_id' => $posko->id,
                'name' => 'Pendidikan',
                'description' => 'Mengajar anak desa',
            ])
            ->assertRedirect();

        $this->actingAs($this->admin)
            ->post(route('kelolaAnggota.simpan'), [
                'name' => 'Budi Santoso',
                'email' => 'budi@kknm.unsub.ac.id',
                'npm_or_nidn' => 'D1A230199',
                'password' => 'Password123!',
                'custom_role_id' => $roleMhs->id,
                'posko_id' => $posko->id,
                'is_verified' => true,
            ])
            ->assertRedirect();

        $mahasiswa = User::query()->where('email', 'budi@kknm.unsub.ac.id')->firstOrFail();
        $mahasiswa->update(['device_id' => 'device-abc-123456']);

        $this->actingAs($this->admin)
            ->patch(route('kelolaAnggota.resetPerangkat', $mahasiswa))
            ->assertRedirect();

        $this->assertNull($mahasiswa->fresh()?->device_id);
    }

    public function test_mahasiswa_wajib_memiliki_posko_saat_dibuat(): void
    {
        $roleMhs = CustomRole::query()->where('name', CustomRole::MAHASISWA)->firstOrFail();

        $this->actingAs($this->admin)
            ->post(route('kelolaAnggota.simpan'), [
                'name' => 'Tanpa Posko',
                'email' => 'tanpaposko@kknm.unsub.ac.id',
                'password' => 'Password123!',
                'custom_role_id' => $roleMhs->id,
                'posko_id' => null,
            ])
            ->assertSessionHasErrors('posko_id');
    }
}
