<?php

namespace Tests\Feature;

use App\Models\CustomRole;
use App\Models\Event;
use App\Models\PoskoSetting;
use App\Models\ProgramKerja;
use App\Models\User;
use Database\Seeders\CustomRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ProkerKalenderGaleriTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $mahasiswa;

    private PoskoSetting $posko;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CustomRoleSeeder::class);

        $roleAdmin = CustomRole::query()->where('name', CustomRole::ADMIN)->firstOrFail();
        $roleMhs = CustomRole::query()->where('name', CustomRole::MAHASISWA)->firstOrFail();

        $this->posko = PoskoSetting::query()->create([
            'nama_posko' => 'Posko 01 Cibogo',
            'desa' => 'Cibogo',
            'kecamatan' => 'Cibogo',
            'latitude' => -6.5715,
            'longitude' => 107.7587,
        ]);

        $this->admin = User::factory()->create([
            'custom_role_id' => $roleAdmin->id,
            'posko_id' => $this->posko->id,
        ]);

        $this->mahasiswa = User::factory()->create([
            'custom_role_id' => $roleMhs->id,
            'posko_id' => $this->posko->id,
        ]);
    }

    public function test_crud_program_kerja_dan_kalender_agenda(): void
    {
        $this->actingAs($this->admin)
            ->post(route('programKerja.simpan'), [
                'posko_id' => $this->posko->id,
                'title' => 'Pengolahan Bank Sampah',
                'target_output' => '30 KK terlibat',
                'start_date' => '2026-12-16',
                'end_date' => '2026-12-30',
                'progress_percent' => 50,
                'status' => 'in_progress',
            ])
            ->assertSessionHasNoErrors();

        $proker = ProgramKerja::query()->where('title', 'Pengolahan Bank Sampah')->firstOrFail();
        $this->assertSame(50, $proker->progress_percent);

        $this->actingAs($this->admin)
            ->post(route('kalenderAgenda.simpan'), [
                'posko_id' => $this->posko->id,
                'title' => 'Rapat Koordinasi Mingguan',
                'location' => 'Balai Desa Cibogo',
                'start_datetime' => '2026-12-18 09:00:00',
                'end_datetime' => '2026-12-18 11:00:00',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('events', ['title' => 'Rapat Koordinasi Mingguan']);
        $agenda = Event::query()->firstOrFail();

        // Mahasiswa bisa melihat halaman proker & kalender, namun tidak bisa mengubah
        $this->actingAs($this->mahasiswa)->get(route('programKerja.tampilkan'))->assertOk();
        $this->actingAs($this->mahasiswa)->get(route('kalenderAgenda.tampilkan'))->assertOk();
        $this->actingAs($this->mahasiswa)->delete(route('kalenderAgenda.hapus', $agenda))->assertForbidden();
    }

    public function test_ep_galeri_immich_unggah_foto_valid_dan_tolak_file_berbahaya(): void
    {
        config([
            'services.immich.url' => 'http://immich.test:2283',
            'services.immich.api_key' => 'kunci-rahasia-uji',
        ]);

        Http::fake([
            'immich.test:2283/api/assets' => Http::response(['id' => 'aset-uuid-123'], 201),
            'immich.test:2283/api/albums' => Http::response([
                ['id' => 'album-uuid-1', 'albumName' => 'KKNM - Posko 01 Cibogo'],
            ], 200),
            'immich.test:2283/api/albums/album-uuid-1/assets' => Http::response([], 200),
            'immich.test:2283/api/albums/album-uuid-1' => Http::response([
                'id' => 'album-uuid-1',
                'assets' => [
                    [
                        'id' => 'aset-uuid-123',
                        'originalFileName' => 'kegiatan.jpg',
                        'type' => 'IMAGE',
                        'fileCreatedAt' => '2026-12-16T08:00:00Z',
                    ],
                ],
            ], 200),
            'immich.test:2283/api/assets/aset-uuid-123/thumbnail*' => Http::response('fake-jpg-bytes', 200, ['Content-Type' => 'image/jpeg']),
        ]);

        // EP Valid: JPG
        $this->actingAs($this->mahasiswa)
            ->post(route('galeriKegiatan.unggah'), [
                'posko_id' => $this->posko->id,
                'berkas' => UploadedFile::fake()->create('kegiatan.jpg', 200, 'image/jpeg'),
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        // EP Tidak Valid: PHP script ditolak
        $this->actingAs($this->mahasiswa)
            ->post(route('galeriKegiatan.unggah'), [
                'posko_id' => $this->posko->id,
                'berkas' => UploadedFile::fake()->create('shell.php', 10),
            ])
            ->assertSessionHasErrors('berkas');

        // Proxy thumbnail & halaman galeri
        $this->actingAs($this->mahasiswa)
            ->get(route('galeriKegiatan.tampilkan'))
            ->assertOk();

        $this->actingAs($this->mahasiswa)
            ->get(route('galeriKegiatan.thumbnail', 'aset-uuid-123'))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg');
    }
}
