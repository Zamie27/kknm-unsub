<?php

namespace Database\Seeders;

use App\Models\CustomRole;
use App\Models\Division;
use App\Models\PoskoSetting;
use App\Models\ProgramKerja;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call(CustomRoleSeeder::class);

        $roleAdmin = CustomRole::query()->where('name', CustomRole::ADMIN)->firstOrFail();
        $roleDpl = CustomRole::query()->where('name', CustomRole::DPL)->firstOrFail();
        $roleMahasiswa = CustomRole::query()->where('name', CustomRole::MAHASISWA)->firstOrFail();

        $dpl = User::query()->updateOrCreate(
            ['email' => 'dpl@kknm.unsub.ac.id'],
            [
                'name' => 'Caca Arif Herdian, M.Kom.',
                'npm_or_nidn' => '0415109601',
                'password' => 'password',
                'custom_role_id' => $roleDpl->id,
                'is_verified' => true,
            ],
        );

        $posko1 = PoskoSetting::query()->updateOrCreate(
            ['nama_posko' => 'Posko KKNM Desa Sukamulya'],
            [
                'dpl_id' => $dpl->id,
                'desa' => 'Sukamulya',
                'kecamatan' => 'Pagaden',
                'latitude' => -6.5405000,
                'longitude' => 107.7982000,
                'radius_meter' => 50,
                'jam_masuk' => '08:00:00',
                'jam_pulang' => '16:00:00',
                'toleransi_masuk_sebelum_menit' => 15,
                'toleransi_masuk_sesudah_menit' => 30,
                'toleransi_pulang_sesudah_menit' => 30,
                'batas_akurasi_gps_meter' => 100,
                'wajib_passkey' => false,
            ],
        );

        $posko2 = PoskoSetting::query()->updateOrCreate(
            ['nama_posko' => 'Posko KKNM Desa Cijambe'],
            [
                'dpl_id' => $dpl->id,
                'desa' => 'Cijambe',
                'kecamatan' => 'Cijambe',
                'latitude' => -6.6121000,
                'longitude' => 107.7654000,
                'radius_meter' => 50,
                'jam_masuk' => '08:00:00',
                'jam_pulang' => '16:00:00',
                'toleransi_masuk_sebelum_menit' => 15,
                'toleransi_masuk_sesudah_menit' => 30,
                'toleransi_pulang_sesudah_menit' => 30,
                'batas_akurasi_gps_meter' => 100,
                'wajib_passkey' => false,
            ],
        );

        $divisiHumas = Division::query()->updateOrCreate(
            ['posko_id' => $posko1->id, 'name' => 'Humas & Publikasi'],
            ['description' => 'Dokumentasi kegiatan, publikasi desa, dan hubungan masyarakat.'],
        );

        $divisiAcara = Division::query()->updateOrCreate(
            ['posko_id' => $posko1->id, 'name' => 'Acara & Program Kerja'],
            ['description' => 'Koordinasi agenda harian dan pelaksanaan program kerja desa.'],
        );

        Division::query()->updateOrCreate(
            ['posko_id' => $posko1->id, 'name' => 'Perlengkapan & Keuangan'],
            ['description' => 'Administrasi kas posko, tagihan iuran, dan kebutuhan operasional.'],
        );

        $divisiPosko2 = Division::query()->updateOrCreate(
            ['posko_id' => $posko2->id, 'name' => 'Program & Dokumentasi'],
            ['description' => 'Koordinasi program kerja dan dokumentasi Posko Cijambe.'],
        );

        User::query()->updateOrCreate(
            ['email' => 'admin@kknm.unsub.ac.id'],
            [
                'name' => 'Muhammad Ridho Al Zamzami',
                'npm_or_nidn' => 'D1A230109',
                'password' => 'password',
                'custom_role_id' => $roleAdmin->id,
                'posko_id' => $posko1->id,
                'division_id' => $divisiAcara->id,
                'is_verified' => true,
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'mahasiswa@kknm.unsub.ac.id'],
            [
                'name' => 'Siti Nurhaliza',
                'npm_or_nidn' => 'D1A230110',
                'password' => 'password',
                'custom_role_id' => $roleMahasiswa->id,
                'posko_id' => $posko1->id,
                'division_id' => $divisiHumas->id,
                'is_verified' => true,
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'mahasiswa2@kknm.unsub.ac.id'],
            [
                'name' => 'Budi Santoso',
                'npm_or_nidn' => 'D1A230111',
                'password' => 'password',
                'custom_role_id' => $roleMahasiswa->id,
                'posko_id' => $posko2->id,
                'division_id' => $divisiPosko2->id,
                'is_verified' => true,
            ],
        );

        ProgramKerja::query()->updateOrCreate(
            ['posko_id' => $posko1->id, 'title' => 'Digitalisasi Profil & UMKM Desa Sukamulya'],
            [
                'division_id' => $divisiHumas->id,
                'target_output' => 'Katalog digital UMKM desa dan pelatihan pemasaran daring bagi 20 pelaku usaha.',
                'start_date' => now()->startOfMonth()->toDateString(),
                'end_date' => now()->endOfMonth()->toDateString(),
                'progress_percent' => 45,
                'status' => 'in_progress',
            ],
        );
    }
}
