<?php

namespace Tests\Feature;

use App\Models\CustomRole;
use App\Models\Logbook;
use App\Models\PoskoSetting;
use App\Models\User;
use Database\Seeders\CustomRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogbookDanMonitoringDplTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CustomRoleSeeder::class);
    }

    public function test_mahasiswa_kelola_logbook_dan_dpl_validasi_serta_ekspor_pdf(): void
    {
        $roleDpl = CustomRole::query()->where('name', CustomRole::DPL)->firstOrFail();
        $roleMhs = CustomRole::query()->where('name', CustomRole::MAHASISWA)->firstOrFail();

        $dpl = User::factory()->create(['custom_role_id' => $roleDpl->id]);
        $dplLain = User::factory()->create(['custom_role_id' => $roleDpl->id]);

        $posko = PoskoSetting::query()->create([
            'dpl_id' => $dpl->id,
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

        // Mahasiswa buat logbook
        $this->actingAs($mahasiswa)
            ->post(route('kelolaLogbook.simpan'), [
                'date' => '2026-12-16',
                'title' => 'Sosialisasi UMKM Digital',
                'activity_description' => 'Memberikan pelatihan pemasaran digital kepada pelaku UMKM desa.',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $logbook = Logbook::query()->firstOrFail();
        $this->assertSame('pending', $logbook->verification_status);

        // DPL lain yang tidak membina posko ini -> 403
        $this->actingAs($dplLain)
            ->patch(route('monitoringDpl.validasiLogbook', $logbook), [
                'verification_status' => 'approved',
                'dpl_note' => 'Tidak berhak',
            ])
            ->assertForbidden();

        // DPL pembina menyetujui logbook
        $this->actingAs($dpl)
            ->patch(route('monitoringDpl.validasiLogbook', $logbook), [
                'verification_status' => 'approved',
                'dpl_note' => 'Pelaksanaan sangat baik.',
            ])
            ->assertRedirect();

        $logbook->refresh();
        $this->assertSame('approved', $logbook->verification_status);
        $this->assertSame('Pelaksanaan sangat baik.', $logbook->dpl_note);

        // Logbook yang sudah disetujui tidak boleh dihapus oleh mahasiswa
        $this->actingAs($mahasiswa)
            ->delete(route('kelolaLogbook.hapus', $logbook))
            ->assertRedirect();
        $this->assertDatabaseHas('logbooks', ['id' => $logbook->id]);

        // Ekspor PDF logbook mahasiswa & laporan monitoring DPL
        $this->actingAs($mahasiswa)
            ->get(route('kelolaLogbook.eksporPdf'))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($dpl)
            ->get(route('monitoringDpl.eksporPdf', ['posko_id' => $posko->id]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }
}
