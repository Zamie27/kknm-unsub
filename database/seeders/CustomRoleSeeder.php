<?php

namespace Database\Seeders;

use App\Models\CustomRole;
use Illuminate\Database\Seeder;

class CustomRoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'name' => CustomRole::ADMIN,
                'display_name' => 'Administrator Sistem / Pengurus Posko',
                'permissions' => ['*'],
            ],
            [
                'name' => CustomRole::DPL,
                'display_name' => 'Dosen Pembimbing Lapangan',
                'permissions' => ['monitoring.lihat', 'logbook.validasi', 'keuangan.lihat', 'dokumen.lihat', 'galeri.lihat', 'proker.lihat', 'kalender.lihat'],
            ],
            [
                'name' => CustomRole::MAHASISWA,
                'display_name' => 'Mahasiswa',
                'permissions' => ['presensi.buat', 'logbook.kelola', 'iuran.bayar', 'keuangan.lihat', 'dokumen.kelola', 'galeri.kelola', 'proker.lihat', 'kalender.lihat'],
            ],
        ];

        foreach ($roles as $role) {
            CustomRole::query()->updateOrCreate(
                ['name' => $role['name']],
                $role,
            );
        }
    }
}
