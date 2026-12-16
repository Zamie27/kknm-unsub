<?php

namespace Tests\Feature;

use App\Models\CustomRole;
use App\Models\PoskoSetting;
use App\Models\ProgramKerja;
use App\Models\ProkerDocument;
use App\Models\User;
use Database\Seeders\CustomRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ArsipDokumenMinioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CustomRoleSeeder::class);
        Storage::fake('s3');
    }

    public function test_ep_unggah_dokumen_valid_dan_tolak_ekstensi_berbahaya_serta_terlalu_besar(): void
    {
        $roleMhs = CustomRole::query()->where('name', CustomRole::MAHASISWA)->firstOrFail();
        $posko = PoskoSetting::query()->create([
            'nama_posko' => 'Posko 01 Cibogo',
            'desa' => 'Cibogo',
            'kecamatan' => 'Cibogo',
            'latitude' => -6.5715,
            'longitude' => 107.7587,
        ]);

        $mahasiswa = User::factory()->create([
            'custom_role_id' => $roleMhs->id,
            'posko_id' => $posko->id,
        ]);

        $proker = ProgramKerja::query()->create([
            'posko_id' => $posko->id,
            'title' => 'Digitalisasi UMKM Desa',
            'progress_percent' => 30,
            'status' => 'in_progress',
        ]);

        // EP Valid: PDF <= 10MB
        $this->actingAs($mahasiswa)
            ->post(route('kelolaDokumen.simpan'), [
                'program_kerja_id' => $proker->id,
                'title' => 'Proposal UMKM',
                'berkas' => UploadedFile::fake()->create('proposal.pdf', 500, 'application/pdf'),
            ])
            ->assertSessionHasNoErrors();

        $dokumen = ProkerDocument::query()->firstOrFail();
        Storage::disk('s3')->assertExists($dokumen->object_key);

        // Unduh dokumen
        $this->actingAs($mahasiswa)
            ->get(route('kelolaDokumen.unduh', $dokumen))
            ->assertOk();

        // EP Tidak Valid: file .exe ditolak
        $this->actingAs($mahasiswa)
            ->post(route('kelolaDokumen.simpan'), [
                'program_kerja_id' => $proker->id,
                'title' => 'Malware',
                'berkas' => UploadedFile::fake()->create('virus.exe', 100),
            ])
            ->assertSessionHasErrors('berkas');

        // EP Tidak Valid: file > 10MB ditolak
        $this->actingAs($mahasiswa)
            ->post(route('kelolaDokumen.simpan'), [
                'program_kerja_id' => $proker->id,
                'title' => 'PDF Raksasa',
                'berkas' => UploadedFile::fake()->create('besar.pdf', 11000, 'application/pdf'),
            ])
            ->assertSessionHasErrors('berkas');

        // Hapus dokumen
        $this->actingAs($mahasiswa)
            ->delete(route('kelolaDokumen.hapus', $dokumen))
            ->assertRedirect();

        $this->assertDatabaseMissing('proker_documents', ['id' => $dokumen->id]);
        Storage::disk('s3')->assertMissing($dokumen->object_key);
    }
}
