# BLUEPRINT LENGKAP PENGEMBANGAN SISTEM INFORMASI MANAJEMEN POSKO KKNM (UNSUB)

Dokumen ini adalah **Single Source of Truth** untuk pengembangan aplikasi di `D:\Coding\Herd\kknm-unsub` agar seluruh kode, skema database, hak akses, dan pengujian tetap 100% sinkron dengan naskah skripsi **Muhammad Ridho Al Zamzami (NPM: D1A230109)** — _"Perancangan Sistem Informasi Manajemen Posko Kuliah Kerja Nyata Mahasiswa (KKNM) Berbasis Web pada Universitas Subang"_.

---

## 1. Status Proyek Saat Ini (`D:\Coding\Herd\kknm-unsub`)

- **Framework**: Laravel `^13.17` + Inertia.js `^3.0` + Vue `^3.5` (TypeScript + Tailwind CSS v4 + Reka UI + Lucide Vue + Fortify).
- **Setup Awal yang Perlu Dilakukan**:
    1. Inisialisasi Git & hubungkan ke repositori GitHub baru (`git init`, `git remote add origin ...`).
    2. Buat `docker-compose.yml` lokal untuk **MySQL** & **MinIO Object Storage** (Immich menyusul di Sprint 4).
    3. Ubah `.env` dari SQLite default starter kit ke **MySQL** (sesuai Bab II & III).
    4. Install dependensi tambahan sesuai kebutuhan Sprint:
        - Backend: `league/flysystem-aws-s3-v3` (MinIO S3 Driver), generator QR UUID v4.
        - Frontend: `leaflet` + `@types/leaflet` (peta & circle geofencing), scanner QR kamera (misal `html5-qrcode`).

---

## 2. Penjaga Ruang Lingkup (Scope Guard — WAJIB DIPATUHI)

Aplikasi ini mengadopsi pola teknis dari referensi `D:\Coding\Herd\superposko`, **TETAPI hanya mengimplementasikan 11 Product Backlog (`PB-1` s.d. `PB-11`)** berbasis fungsi manajemen **POAC** (_Planning, Organizing, Actuating, Controlling_).

### DILARANG MEMASUKKAN FITUR BERIKUT (Out of Scope):

- **JANGAN** menyalin modul `Inventory`, `Logistic`, dan `DutyRoster` (dikeluarkan dari scope skripsi per 04-10-2026).
- **JANGAN** menyalin modul komersial/tambahan dari `superposko` seperti `Payment/Tripay`, `Preorder`, `SubscriptionRequest`, `Article/News`, `Poll/Voting`, `Aspiration`, `BugReport`.
- **TIDAK** ada integrasi _payment gateway_, **TIDAK** ada biometrik sidik jari/wajah, dan **TIDAK** terhubung ke sistem LPPM Universitas Subang maupun penilaian yudisium.

---

## 3. Product Backlog Lengkap (`PB-1` s.d. `PB-11`)

|    ID     | Nama Backlog                  | Pilar POAC  | Kepentingan (1–10) | Estimasi (Hari) | Deskripsi                                                                             |
| :-------: | :---------------------------- | :---------: | :----------------: | :-------------: | :------------------------------------------------------------------------------------ |
| **PB-1**  | Autentikasi & Manajemen Peran | Organizing  |         10         |        1        | Sistem dapat membedakan akses DPL, Admin/Pengurus Posko, dan Anggota (Mahasiswa).     |
| **PB-2**  | Manajemen Posko & Divisi      | Organizing  |         9          |        2        | Pengurus dapat mendaftarkan struktur divisi dan anggota posko KKNM.                   |
| **PB-3**  | Presensi Geofencing & QR Code |  Actuating  |         10         |        4        | Mahasiswa dapat melakukan absen mandiri berdasar batas radius GPS dan _scan_ QR.      |
| **PB-4**  | Logbook Kegiatan Harian       |  Actuating  |         9          |        3        | Mahasiswa dapat menulis aktivitas harian di posko sebagai bahan evaluasi.             |
| **PB-5**  | Dasbor Pemantauan DPL         | Controlling |         10         |        4        | DPL dapat memverifikasi presensi dan membaca logbook bimbingannya dari jarak jauh.    |
| **PB-6**  | Manajemen Kas Posko           |  Actuating  |         8          |        3        | Bendahara dapat mencatat uang kas masuk/keluar beserta bukti nota pembayaran.         |
| **PB-7**  | Tagihan Iuran (`CashDue`)     |  Actuating  |         7          |        2        | Pengurus dapat membuat notifikasi tagihan iuran wajib kepada seluruh anggota.         |
| **PB-8**  | Arsip Dokumen (`MinIO`)       |  Planning   |         9          |        2        | Semua dokumen proposal & laporan disimpan secara terisolasi via Object Storage MinIO. |
| **PB-9**  | Program Kerja Divisi          |  Planning   |         8          |        2        | Pengurus divisi dapat merencanakan luaran program kerja KKNM.                         |
| **PB-10** | Kalender Agenda (`Event`)     |  Planning   |         8          |        2        | Sistem menampilkan jadwal kalender kegiatan agar tidak ada jadwal yang bentrok.       |
| **PB-11** | Galeri Dokumentasi (`Immich`) |  Actuating  |         9          |        3        | Foto/video kegiatan diunggah dan disimpan ke Immich Media Server API.                 |
| **Total** |                               |             |                    |     **28**      | _(Velocity: 10 hari × 70% Focus Factor = 7 hari estimasi per Sprint)_                 |

---

## 4. Rincian Sprint Backlog (`Sprint 1` s.d. `Sprint 4`)

### Sprint 1 — Fondasi, Divisi & Presensi Kritis (7 Hari Estimasi)

_Tujuan_: Membangun fondasi sistem (Autentikasi), struktur anggota posko, dan fitur paling kritis yakni verifikasi kehadiran (Presensi Geofencing & QR Code).

- **`PB-1` (Autentikasi — 1 hari)**:
    - _Story_: Sebagai pengguna, saya dapat masuk dengan aman sesuai peran saya.
    - _Tasks_: (1) Membuat migrasi & seeder `CustomRole`; (2) Mendesain antarmuka Login Vue.js.
- **`PB-2` (Manajemen Divisi — 2 hari)**:
    - _Story_: Sebagai ketua, saya dapat memetakan anggota ke divisinya masing-masing.
    - _Tasks_: (1) Membuat CRUD Struktur Organisasi/Divisi & Konfigurasi Posko; (2) Membuat `Controller` Manajemen Anggota.
- **`PB-3` (Presensi — 4 hari)**:
    - _Story_: Sebagai mahasiswa, saya dapat memindai QR code dan memvalidasi posisi GPS saya di dalam posko.
    - _Tasks_: (1) Integrasi `Leaflet.js` & rumus `Haversine`; (2) QR statis per posko dicetak & ditempel, penerbitan ulang oleh admin/DPL dengan berita acara (UUID v4); (3) Pengujian penolakan batas radius 50m.

### Sprint 2 — Logbook Harian & Pengawasan DPL (7 Hari Estimasi)

_Tujuan_: Mengembangkan fitur pelaporan kegiatan oleh mahasiswa dan wadah pemantauannya oleh DPL (_Controlling_).

- **`PB-4` (Logbook — 3 hari)**:
    - _Story_: Sebagai mahasiswa, saya ingin mencatat laporan rutin secara harian.
    - _Tasks_: (1) Membuat tabel `logbooks`; (2) Desain form input dan list logbook.
- **`PB-5` (Dasbor DPL — 4 hari)**:
    - _Story_: Sebagai DPL, saya ingin melihat statistik kehadiran dan logbook mahasiswa saya.
    - _Tasks_: (1) Desain halaman Dasbor DPL khusus; (2) Query rekapitulasi data kehadiran; (3) Fitur "Validasi/Verifikasi" logbook.

### Sprint 3 — Keuangan Transparan & Arsip MinIO (7 Hari Estimasi)

_Tujuan_: Membangun modul transparansi finansial dan perlindungan arsip dokumen resmi kelompok.

- **`PB-6` (Kas Posko — 3 hari)**:
    - _Story_: Sebagai bendahara, saya ingin mencatat semua pemasukan dan pengeluaran.
    - _Tasks_: (1) Membuat CRUD mutasi `finances`; (2) Upload lampiran bukti bayar (_receipt_) ke MinIO.
- **`PB-7` (Iuran `CashDue` — 2 hari)**:
    - _Story_: Sebagai bendahara, saya ingin menagih iuran kepada kelompok tanpa chat manual.
    - _Tasks_: Membuat logika relasi _many-to-many_ untuk tagihan pengguna (`cash_dues`).
- **`PB-8` (Arsip MinIO — 2 hari)**:
    - _Story_: Sebagai pengguna, saya ingin mengunggah proposal/laporan tanpa memenuhi memori hosting.
    - _Tasks_: (1) Konfigurasi S3 Driver di Laravel; (2) Implementasi upload stream & Presigned URL ke wadah MinIO.

### Sprint 4 — Koordinasi Proker, Kalender & Galeri Immich (7 Hari Estimasi)

_Tujuan_: Membangun fitur koordinasi lintas divisi (_Planning_) dan galeri dokumentasi visual.

- **`PB-9` (Program Kerja — 2 hari)**:
    - _Story_: Sebagai anggota, saya ingin melihat daftar proker divisi saya.
    - _Tasks_: Membuat modul CRUD target luaran `program_kerja`.
- **`PB-10` (Kalender Event — 2 hari)**:
    - _Story_: Sebagai anggota, saya ingin mengecek jadwal kegiatan di kalender.
    - _Tasks_: (1) Integrasi Library Calendar Vue.js; (2) Membuat `Controller Events`.
- **`PB-11` (Galeri Immich — 3 hari)**:
    - _Story_: Sebagai pengguna, saya ingin menyimpan foto luaran desa yang aman.
    - _Tasks_: (1) Setup Endpoint API Key ke Server Immich; (2) Integrasi pengiriman aset `multipart/form-data`.

---

## 5. Spesifikasi Kebutuhan Sistem (SRS)

### A. Kebutuhan Fungsional (`SRS-F-01` s.d. `SRS-F-10`)

|   Kode SRS   | Aktor Terkait                  | Deskripsi Kebutuhan                                                                      |
| :----------: | :----------------------------- | :--------------------------------------------------------------------------------------- |
| **SRS-F-01** | Mahasiswa, Pengurus Posko, DPL | Sistem dapat memproses pendaftaran akun dan autentikasi pengguna.                        |
| **SRS-F-02** | Pengurus Posko                 | Sistem dapat mengelola konfigurasi pengaturan posko (Lat/Long, radius, jam operasional). |
| **SRS-F-03** | Mahasiswa, Pengurus Posko      | Sistem dapat memproses rekam presensi _geofencing_ GPS (+ QR statis posko).              |
| **SRS-F-04** | Mahasiswa, Pengurus Posko, DPL | Sistem dapat mengelola data _logbook_ harian.                                            |
| **SRS-F-05** | Pengurus Posko                 | Sistem dapat mengelola data tagihan iuran kas (`CashDue`).                               |
| **SRS-F-06** | Mahasiswa, Pengurus Posko, DPL | Sistem dapat mengelola data berkas program kerja dan laporan.                            |
| **SRS-F-07** | Mahasiswa, Pengurus Posko, DPL | Sistem dapat menampilkan galeri media dokumentasi kegiatan (Immich).                     |
| **SRS-F-08** | Mahasiswa, Pengurus Posko, DPL | Sistem dapat menampilkan dasbor rekapitulasi statistik.                                  |
| **SRS-F-09** | Mahasiswa, Pengurus Posko, DPL | Sistem dapat mengelola data transaksi keuangan posko (`finances`).                       |
| **SRS-F-10** | Pengurus Posko                 | Sistem dapat mengelola data anggota dan struktur jabatan/divisi posko.                   |

### B. Kebutuhan Non-Fungsional (`SRS-NF-01` s.d. `SRS-NF-07`)

- **`SRS-NF-01`**: Waktu respons komputasi validasi jarak _geofencing_ pada presensi ≤ **3 detik** pada koneksi internet standar.
- **`SRS-NF-02`**: Antarmuka bersifat **Single Page Application (SPA)** menggunakan Inertia.js tanpa _full page reload_.
- **`SRS-NF-03`**: Antarmuka **responsive** (nyaman di _smartphone_ mahasiswa maupun _desktop_ DPL).
- **`SRS-NF-04`**: Mendukung teknologi **PWA** agar dapat diinstal ke layar utama _smartphone_/laptop.
- **`SRS-NF-05`**: Arsitektur jaringan tidak mengekspos port VPS langsung ke publik (**Zero Inbound** via **Cloudflare Tunnels**).
- **`SRS-NF-06`**: Penyimpanan berkas terpisah dari DB relasional (**MinIO** untuk dokumen, **Immich** untuk foto/video).
- **`SRS-NF-07`**: Seluruh komponen layanan berjalan terisolasi di dalam ekosistem **Docker Compose**.

---

## 6. Aktor & Daftar Use Case (`UC-01` s.d. `UC-12`)

### Aktor

1. **Mahasiswa**: Anggota posko (presensi geofencing, logbook harian, bayar iuran kas, unggah dokumen proker).
2. **Pengurus Posko**: Ketua/Bendahara (turunan Mahasiswa + atur koordinat posko, buat tagihan kas, kelola anggota & divisi).
3. **DPL**: Dosen Pembimbing Lapangan (monitoring & evaluasi dasbor rekapitulasi kehadiran, validasi logbook, pantau arsip dokumen).

### Daftar Use Case

|  Kode UC  | Nama Use Case                 | Aktor                          | Deskripsi                                                                              |
| :-------: | :---------------------------- | :----------------------------- | :------------------------------------------------------------------------------------- |
| **UC-01** | Autentikasi Pengguna          | Mahasiswa, Pengurus Posko, DPL | Proses daftar akun, masuk (_login_), dan keluar (_logout_).                            |
| **UC-02** | Lihat Dasbor Sistem           | Mahasiswa, Pengurus Posko, DPL | Melihat ringkasan data statistik dan pengumuman pada halaman utama.                    |
| **UC-03** | Lihat Galeri Kegiatan         | Mahasiswa, Pengurus Posko, DPL | Mengakses antarmuka galeri dari _Immich Server_ untuk foto/video KKNM.                 |
| **UC-04** | Presensi Geofencing           | Mahasiswa, Pengurus Posko      | Rekam kehadiran (masuk & pulang) berbasis koordinat GPS + _scan_ QR.                   |
| **UC-05** | Kelola Logbook Harian         | Mahasiswa, Pengurus Posko      | Menambah, melihat, dan mengubah catatan aktivitas harian.                              |
| **UC-06** | Bayar Kas & Iuran             | Mahasiswa, Pengurus Posko      | Konfirmasi pembayaran tagihan kas dan melihat histori pengeluaran.                     |
| **UC-07** | Kelola Dokumen                | Mahasiswa, Pengurus Posko      | Mengunggah (_upload_) dan mengunduh berkas laporan melalui MinIO.                      |
| **UC-08** | Atur Konfigurasi Posko        | Pengurus Posko                 | Menentukan titik koordinat inti posko (Lat/Long), batas radius, dan jam operasional.   |
| **UC-09** | Kelola Tagihan Kas            | Pengurus Posko                 | Membuat daftar tagihan iuran wajib baru kepada anggota kelompok.                       |
| **UC-10** | Kelola Keuangan Posko         | Mahasiswa, Pengurus Posko, DPL | Melihat (semua aktor) dan mencatat (pengurus) transaksi kas masuk/keluar + bukti nota. |
| **UC-11** | Kelola Data Anggota           | Pengurus Posko                 | Memverifikasi anggota baru dan memberikan peran/jabatan divisi.                        |
| **UC-12** | Lakukan Monitoring & Evaluasi | DPL                            | Membaca rekapitulasi presensi dan memvalidasi kebenaran _logbook_ mahasiswa.           |

---

## 7. Rancangan Skema Database Inti (MySQL)

Tabel-tabel berikut menjadi acuan _Migrations_, _Eloquent Models_, dan _Class Diagram_ Bab III:

1. `custom_roles` (`id`, `name` [mahasiswa/pengurus_posko/dpl], `display_name`, `permissions`)
2. `divisions` (`id`, `name`, `description`)
3. `users` (`id`, `name`, `email`, `npm_or_nidn`, `password`, `custom_role_id`, `division_id`, `is_verified`)
4. `posko_settings` (`id`, `nama_posko`, `desa`, `kecamatan`, `latitude`, `longitude`, `radius_meter`, `jam_masuk`, `jam_pulang`)
5. `qr_tokens` (`id`, `posko_id`, `token` [UUID v4], `type`, `berita_acara`, `expires_at` [nullable], `created_by`)
6. `attendances` (`id`, `user_id`, `date`, `check_in_at`, `check_out_at`, `latitude`, `longitude`, `distance_meter`, `qr_token_id`, `status`)
7. `logbooks` (`id`, `user_id`, `date`, `title`, `activity_description`, `verification_status` [pending/approved/rejected], `dpl_note`, `verified_by`, `verified_at`)
8. `finances` (`id`, `type` [income/expense], `amount`, `category`, `description`, `transaction_date`, `receipt_object_key` [MinIO], `created_by`)
9. `cash_dues` (`id`, `title`, `amount`, `due_date`, `description`, `created_by`)
10. `cash_due_user` (`id`, `cash_due_id`, `user_id`, `status` [unpaid/pending/paid], `proof_object_key` [MinIO], `paid_at`)
11. `program_kerjas` (`id`, `division_id`, `title`, `target_output`, `start_date`, `end_date`, `progress_percent`, `status`)
12. `proker_documents` (`id`, `program_kerja_id`, `title`, `file_name`, `mime_type`, `file_size`, `object_key` [MinIO], `uploaded_by`)
13. `events` (`id`, `division_id`, `title`, `description`, `start_datetime`, `end_datetime`, `location`, `created_by`)

---

## 8. Target Pengujian untuk Bab IV (Bangun Kode dengan Memikirkan Ini)

1. **Alpha Testing (_Black Box_ — Equivalence Partitioning & BVA)**:
    - **Geofencing (BVA)**: Uji jarak `49m` (diterima), `50m` (batas diterima), `51m` (ditolak).
    - **QR Statis Posko**: Uji token QR aktif posko, token QR lama setelah diterbitkan QR baru (berita acara), dan token palsu.
    - **Upload MinIO & Immich (EP)**: Uji format valid (`PDF/DOCX/XLSX/PPTX` untuk MinIO; `JPG/PNG/MP4` untuk Immich), format terlarang (`.exe/.php` ditolak), dan ukuran melebihi batas maksimal.
    - **Kalkulasi Kas & Iuran**: Uji akurasi saldo masuk/keluar dan perubahan status lunas `cash_due_user`.
2. **Beta Testing (UAT Skala Likert — Purposive Sampling)**:
    - Responden: **DPL**, **Ketua/Wakil/Bendahara (Pengurus Posko)**, dan **Anggota Mahasiswa**.
