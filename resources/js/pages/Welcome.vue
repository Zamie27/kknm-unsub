<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { dashboard, login } from '@/routes';
</script>

<template>
    <Head title="Sistem Informasi Manajemen Posko KKNM - Universitas Subang" />

    <div
        class="flex min-h-screen flex-col items-center justify-center bg-gradient-to-br from-slate-50 via-blue-50 to-emerald-50 p-6 text-slate-900 dark:from-slate-950 dark:via-slate-900 dark:to-slate-950 dark:text-slate-100"
    >
        <div
            class="w-full max-w-3xl rounded-2xl border border-slate-200 bg-white/95 p-8 shadow-xl backdrop-blur md:p-12 dark:border-slate-800 dark:bg-slate-900/90"
        >
            <div class="flex flex-wrap items-center justify-between gap-4">
                <span
                    class="inline-flex items-center rounded-full bg-blue-100 px-3 py-1 text-xs font-semibold text-blue-800 dark:bg-blue-950 dark:text-blue-200"
                >
                    Universitas Subang • KKNM Terpadu
                </span>
                <div class="flex items-center gap-3">
                    <Link
                        v-if="$page.props.auth.user"
                        :href="dashboard()"
                        class="inline-flex items-center rounded-lg bg-blue-700 px-5 py-2 text-sm font-semibold text-white transition hover:bg-blue-800"
                    >
                        Buka Dasbor
                    </Link>
                    <Link
                        v-else
                        :href="login()"
                        class="inline-flex items-center rounded-lg bg-blue-700 px-5 py-2 text-sm font-semibold text-white transition hover:bg-blue-800"
                    >
                        Masuk Sistem
                    </Link>
                </div>
            </div>

            <h1 class="mt-6 text-3xl font-bold tracking-tight md:text-4xl">
                Sistem Informasi Manajemen Posko KKNM
            </h1>
            <p class="mt-3 text-base text-slate-600 dark:text-slate-300">
                Platform terpadu untuk presensi berbasis Geofencing &amp; QR
                Dinamis, logbook kegiatan harian, monitoring DPL, keuangan kas
                posko, arsip dokumen MinIO, kalender agenda, dan galeri
                dokumentasi Immich.
            </p>

            <div class="mt-8 grid gap-4 sm:grid-cols-3">
                <div
                    class="rounded-xl border border-slate-200 p-4 dark:border-slate-800"
                >
                    <h2 class="text-sm font-semibold">
                        Presensi Anti-Titip Absen
                    </h2>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        Validasi Haversine GPS, QR statis posko + berita acara,
                        jendela absen 06:00-09:00 &amp; 19:00-22:00, ikatan
                        perangkat, dan verifikasi Passkey.
                    </p>
                </div>
                <div
                    class="rounded-xl border border-slate-200 p-4 dark:border-slate-800"
                >
                    <h2 class="text-sm font-semibold">
                        Monitoring DPL Multi-Posko
                    </h2>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        Validasi logbook harian, audit kehadiran, dan ekspor
                        laporan PDF per posko binaan.
                    </p>
                </div>
                <div
                    class="rounded-xl border border-slate-200 p-4 dark:border-slate-800"
                >
                    <h2 class="text-sm font-semibold">
                        Administrasi &amp; Arsip Cloud
                    </h2>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        Kas posko, iuran anggota, arsip dokumen MinIO S3,
                        program kerja, dan galeri Immich.
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>
