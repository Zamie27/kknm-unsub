<?php

namespace Tests\Feature;

use App\Models\CashDueUser;
use App\Models\CustomRole;
use App\Models\Finance;
use App\Models\PoskoSetting;
use App\Models\User;
use Database\Seeders\CustomRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KeuanganDanIuranTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CustomRoleSeeder::class);
        Storage::fake('s3');
    }

    public function test_keuangan_kas_posko_dan_siklus_iuran_anggota_dengan_minio(): void
    {
        $roleAdmin = CustomRole::query()->where('name', CustomRole::ADMIN)->firstOrFail();
        $roleMhs = CustomRole::query()->where('name', CustomRole::MAHASISWA)->firstOrFail();

        $posko = PoskoSetting::query()->create([
            'nama_posko' => 'Posko 01 Cibogo',
            'desa' => 'Cibogo',
            'kecamatan' => 'Cibogo',
            'latitude' => -6.5715,
            'longitude' => 107.7587,
        ]);

        $admin = User::factory()->create([
            'custom_role_id' => $roleAdmin->id,
            'posko_id' => $posko->id,
        ]);
        $mahasiswa = User::factory()->create([
            'custom_role_id' => $roleMhs->id,
            'posko_id' => $posko->id,
        ]);

        // Admin catat pemasukan & pengeluaran dengan lampiran nota
        $this->actingAs($admin)
            ->post(route('kelolaKeuangan.simpan'), [
                'posko_id' => $posko->id,
                'type' => 'income',
                'amount' => 500000,
                'category' => 'Dana Awal Posko',
                'transaction_date' => '2026-12-16',
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->post(route('kelolaKeuangan.simpan'), [
                'posko_id' => $posko->id,
                'type' => 'expense',
                'amount' => 125000,
                'category' => 'Spanduk Posko',
                'transaction_date' => '2026-12-16',
                'receipt' => UploadedFile::fake()->create('nota-spanduk.jpg', 100, 'image/jpeg'),
            ])
            ->assertSessionHasNoErrors();

        $transaksiNota = Finance::query()->where('type', 'expense')->firstOrFail();
        $this->assertNotNull($transaksiNota->receipt_object_key);
        Storage::disk('s3')->assertExists($transaksiNota->receipt_object_key);

        // Saldo akhir 375.000 & ekspor PDF kas
        $this->actingAs($mahasiswa)
            ->get(route('kelolaKeuangan.eksporPdf', ['posko_id' => $posko->id]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // Admin terbitkan tagihan iuran kolektif
        $this->actingAs($admin)
            ->post(route('kelolaTagihanKas.simpan'), [
                'posko_id' => $posko->id,
                'title' => 'Iuran Kas Minggu 1',
                'amount' => 25000,
                'due_date' => '2026-12-20',
            ])
            ->assertSessionHasNoErrors();

        $tagihanMhs = CashDueUser::query()->where('user_id', $mahasiswa->id)->firstOrFail();
        $this->assertSame('unpaid', $tagihanMhs->status);

        // Mahasiswa unggah bukti bayar
        $this->actingAs($mahasiswa)
            ->post(route('bayarKasIuran.unggahBukti', $tagihanMhs), [
                'bukti_bayar' => UploadedFile::fake()->create('bukti-tf.png', 100, 'image/png'),
            ])
            ->assertSessionHasNoErrors();

        $tagihanMhs->refresh();
        $this->assertSame('pending', $tagihanMhs->status);
        $this->assertNotNull($tagihanMhs->proof_object_key);
        Storage::disk('s3')->assertExists($tagihanMhs->proof_object_key);

        // Admin verifikasi lunas
        $this->actingAs($admin)
            ->patch(route('kelolaTagihanKas.verifikasi', $tagihanMhs), [
                'status' => 'paid',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('paid', $tagihanMhs->fresh()?->status);
    }
}
