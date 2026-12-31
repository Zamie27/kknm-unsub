<?php

use App\Http\Controllers\AturKonfigurasiPoskoController;
use App\Http\Controllers\BayarKasIuranController;
use App\Http\Controllers\DasborSistemController;
use App\Http\Controllers\GaleriKegiatanController;
use App\Http\Controllers\KelolaDataAnggotaController;
use App\Http\Controllers\KelolaDivisiController;
use App\Http\Controllers\KelolaDokumenController;
use App\Http\Controllers\KelolaKalenderAgendaController;
use App\Http\Controllers\KelolaKeuanganPoskoController;
use App\Http\Controllers\KelolaLogbookHarianController;
use App\Http\Controllers\KelolaProgramKerjaController;
use App\Http\Controllers\KelolaTagihanKasController;
use App\Http\Controllers\MonitoringEvaluasiDplController;
use App\Http\Controllers\PresensiGeofencingController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'akunAktif'])->group(function () {
    // Dasbor terpadu (PB-2)
    Route::get('dashboard', [DasborSistemController::class, 'tampilkan'])->name('dashboard');

    // Khusus Admin (PB-1, PB-2, PB-7, PB-9, PB-10)
    Route::middleware(['peran:admin'])->group(function () {
        // Konfigurasi Posko (Geofencing, Jam, Passkey)
        Route::get('pengaturan-posko', [AturKonfigurasiPoskoController::class, 'tampilkan'])->name('pengaturanPosko.tampilkan');
        Route::post('pengaturan-posko', [AturKonfigurasiPoskoController::class, 'simpan'])->name('pengaturanPosko.simpan');
        Route::put('pengaturan-posko/{posko}', [AturKonfigurasiPoskoController::class, 'perbarui'])->name('pengaturanPosko.perbarui');
        Route::delete('pengaturan-posko/{posko}', [AturKonfigurasiPoskoController::class, 'hapus'])->name('pengaturanPosko.hapus');

        // Manajemen Divisi
        Route::get('kelola-divisi', [KelolaDivisiController::class, 'tampilkan'])->name('kelolaDivisi.tampilkan');
        Route::post('kelola-divisi', [KelolaDivisiController::class, 'simpan'])->name('kelolaDivisi.simpan');
        Route::put('kelola-divisi/{divisi}', [KelolaDivisiController::class, 'perbarui'])->name('kelolaDivisi.perbarui');
        Route::delete('kelola-divisi/{divisi}', [KelolaDivisiController::class, 'hapus'])->name('kelolaDivisi.hapus');

        // Manajemen Anggota & Akun Terpusat (Admin, DPL, Mahasiswa)
        Route::get('kelola-anggota', [KelolaDataAnggotaController::class, 'tampilkan'])->name('kelolaAnggota.tampilkan');
        Route::post('kelola-anggota', [KelolaDataAnggotaController::class, 'simpan'])->name('kelolaAnggota.simpan');
        Route::put('kelola-anggota/{anggota}', [KelolaDataAnggotaController::class, 'perbarui'])->name('kelolaAnggota.perbarui');
        Route::patch('kelola-anggota/{anggota}/status', [KelolaDataAnggotaController::class, 'ubahStatusAktif'])->name('kelolaAnggota.ubahStatusAktif');
        Route::patch('kelola-anggota/{anggota}/reset-perangkat', [KelolaDataAnggotaController::class, 'resetPerangkat'])->name('kelolaAnggota.resetPerangkat');
        Route::delete('kelola-anggota/{anggota}', [KelolaDataAnggotaController::class, 'hapus'])->name('kelolaAnggota.hapus');

        // CRUD Kas Posko (PB-6)
        Route::post('kelola-keuangan', [KelolaKeuanganPoskoController::class, 'simpan'])->name('kelolaKeuangan.simpan');
        Route::post('kelola-keuangan/{transaksi}', [KelolaKeuanganPoskoController::class, 'perbarui'])->name('kelolaKeuangan.perbarui');
        Route::delete('kelola-keuangan/{transaksi}', [KelolaKeuanganPoskoController::class, 'hapus'])->name('kelolaKeuangan.hapus');

        // Manajemen Tagihan Kas Iuran & Verifikasi (PB-7)
        Route::get('kelola-tagihan-kas', [KelolaTagihanKasController::class, 'tampilkan'])->name('kelolaTagihanKas.tampilkan');
        Route::post('kelola-tagihan-kas', [KelolaTagihanKasController::class, 'simpan'])->name('kelolaTagihanKas.simpan');
        Route::patch('kelola-tagihan-kas/verifikasi/{pembayaran}', [KelolaTagihanKasController::class, 'verifikasiPembayaran'])->name('kelolaTagihanKas.verifikasi');
        Route::delete('kelola-tagihan-kas/{tagihan}', [KelolaTagihanKasController::class, 'hapus'])->name('kelolaTagihanKas.hapus');

        // CRUD Program Kerja (PB-9)
        Route::post('program-kerja', [KelolaProgramKerjaController::class, 'simpan'])->name('programKerja.simpan');
        Route::put('program-kerja/{programKerja}', [KelolaProgramKerjaController::class, 'perbarui'])->name('programKerja.perbarui');
        Route::delete('program-kerja/{programKerja}', [KelolaProgramKerjaController::class, 'hapus'])->name('programKerja.hapus');

        // CRUD Kalender Agenda (PB-10)
        Route::post('kalender-agenda', [KelolaKalenderAgendaController::class, 'simpan'])->name('kalenderAgenda.simpan');
        Route::put('kalender-agenda/{agenda}', [KelolaKalenderAgendaController::class, 'perbarui'])->name('kalenderAgenda.perbarui');
        Route::delete('kalender-agenda/{agenda}', [KelolaKalenderAgendaController::class, 'hapus'])->name('kalenderAgenda.hapus');

        // Hapus Media Galeri Immich (PB-11)
        Route::delete('galeri-kegiatan/{assetId}', [GaleriKegiatanController::class, 'hapus'])->name('galeriKegiatan.hapus');
    });

    // QR Presensi Statis Posko + Berita Acara (PB-3) — Admin & DPL (DPL hanya posko binaannya)
    Route::middleware(['peran:admin,dpl'])->group(function () {
        Route::get('presensi-geofencing/qr-posko', [PresensiGeofencingController::class, 'tampilkanQr'])->name('presensiGeofencing.tampilkanQr');
        Route::post('presensi-geofencing/qr-posko', [PresensiGeofencingController::class, 'terbitkanQr'])->name('presensiGeofencing.terbitkanQr');
    });

    // Presensi Geofencing + QR statis posko (PB-3)
    Route::get('presensi-geofencing', [PresensiGeofencingController::class, 'tampilkan'])->name('presensiGeofencing.tampilkan');
    Route::post('presensi-geofencing/kirim', [PresensiGeofencingController::class, 'simpan'])
        ->middleware(['peran:mahasiswa,admin'])
        ->name('presensiGeofencing.simpan');
    Route::get('presensi-geofencing/ekspor-pdf', [PresensiGeofencingController::class, 'eksporPdf'])->name('presensiGeofencing.eksporPdf');

    // Logbook Harian Mahasiswa (PB-4)
    Route::middleware(['peran:mahasiswa,admin'])->group(function () {
        Route::get('kelola-logbook', [KelolaLogbookHarianController::class, 'tampilkan'])->name('kelolaLogbook.tampilkan');
        Route::post('kelola-logbook', [KelolaLogbookHarianController::class, 'simpan'])->name('kelolaLogbook.simpan');
        Route::put('kelola-logbook/{logbook}', [KelolaLogbookHarianController::class, 'perbarui'])->name('kelolaLogbook.perbarui');
        Route::delete('kelola-logbook/{logbook}', [KelolaLogbookHarianController::class, 'hapus'])->name('kelolaLogbook.hapus');
        Route::get('kelola-logbook/ekspor-pdf', [KelolaLogbookHarianController::class, 'eksporPdf'])->name('kelolaLogbook.eksporPdf');
    });

    // Monitoring & Evaluasi DPL (PB-5)
    Route::middleware(['peran:dpl,admin'])->group(function () {
        Route::get('monitoring-dpl', [MonitoringEvaluasiDplController::class, 'tampilkan'])->name('monitoringDpl.tampilkan');
        Route::patch('monitoring-dpl/logbook/{logbook}/validasi', [MonitoringEvaluasiDplController::class, 'validasiLogbook'])->name('monitoringDpl.validasiLogbook');
        Route::get('monitoring-dpl/ekspor-pdf', [MonitoringEvaluasiDplController::class, 'eksporPdf'])->name('monitoringDpl.eksporPdf');
    });

    // Keuangan Kas Posko (Baca & PDF untuk semua peran terautentikasi dalam ruang lingkup poskonya) (PB-6)
    Route::get('kelola-keuangan', [KelolaKeuanganPoskoController::class, 'tampilkan'])->name('kelolaKeuangan.tampilkan');
    Route::get('kelola-keuangan/{transaksi}/nota', [KelolaKeuanganPoskoController::class, 'unduhNota'])->name('kelolaKeuangan.unduhNota');
    Route::get('kelola-keuangan/ekspor-pdf', [KelolaKeuanganPoskoController::class, 'eksporPdf'])->name('kelolaKeuangan.eksporPdf');

    // Pembayaran Iuran Kas Mahasiswa (PB-7)
    Route::get('bayar-kas-iuran', [BayarKasIuranController::class, 'tampilkan'])
        ->middleware(['peran:mahasiswa,admin'])
        ->name('bayarKasIuran.tampilkan');
    Route::post('bayar-kas-iuran/{pembayaran}/unggah', [BayarKasIuranController::class, 'unggahBukti'])
        ->middleware(['peran:mahasiswa,admin'])
        ->name('bayarKasIuran.unggahBukti');
    Route::get('bayar-kas-iuran/{pembayaran}/bukti', [BayarKasIuranController::class, 'unduhBukti'])->name('bayarKasIuran.unduhBukti');

    // Arsip Dokumen MinIO (PB-8)
    Route::get('kelola-dokumen', [KelolaDokumenController::class, 'tampilkan'])->name('kelolaDokumen.tampilkan');
    Route::post('kelola-dokumen', [KelolaDokumenController::class, 'simpan'])
        ->middleware(['peran:mahasiswa,admin'])
        ->name('kelolaDokumen.simpan');
    Route::get('kelola-dokumen/{dokumen}/unduh', [KelolaDokumenController::class, 'unduh'])->name('kelolaDokumen.unduh');
    Route::delete('kelola-dokumen/{dokumen}', [KelolaDokumenController::class, 'hapus'])
        ->middleware(['peran:mahasiswa,admin'])
        ->name('kelolaDokumen.hapus');

    // Program Kerja (PB-9)
    Route::get('program-kerja', [KelolaProgramKerjaController::class, 'tampilkan'])->name('programKerja.tampilkan');

    // Kalender Agenda (PB-10)
    Route::get('kalender-agenda', [KelolaKalenderAgendaController::class, 'tampilkan'])->name('kalenderAgenda.tampilkan');

    // Galeri Kegiatan Immich (PB-11)
    Route::get('galeri-kegiatan', [GaleriKegiatanController::class, 'tampilkan'])->name('galeriKegiatan.tampilkan');
    Route::post('galeri-kegiatan/unggah', [GaleriKegiatanController::class, 'unggah'])
        ->middleware(['peran:mahasiswa,admin'])
        ->name('galeriKegiatan.unggah');
    Route::get('galeri-kegiatan/media/{assetId}/thumbnail', [GaleriKegiatanController::class, 'thumbnail'])->name('galeriKegiatan.thumbnail');
    Route::get('galeri-kegiatan/media/{assetId}/asli', [GaleriKegiatanController::class, 'asli'])->name('galeriKegiatan.asli');
});

require __DIR__.'/settings.php';
