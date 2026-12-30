<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import KelolaKalenderAgendaController from '@/actions/App/Http/Controllers/KelolaKalenderAgendaController';
import KelolaLogbookHarianController from '@/actions/App/Http/Controllers/KelolaLogbookHarianController';
import MonitoringEvaluasiDplController from '@/actions/App/Http/Controllers/MonitoringEvaluasiDplController';
import PresensiGeofencingController from '@/actions/App/Http/Controllers/PresensiGeofencingController';
import { formatRupiah, formatTanggalJam, formatWaktu } from '@/lib/format';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Dasbor', href: dashboard() }],
    },
});

type Ringkasan = {
    saldoKas: number;
    totalPemasukan: number;
    totalPengeluaran: number;
    presensiHariIni: number;
    logbookMenunggu: number;
    tagihanBelumLunas: number;
    rataProgresProker: number;
};

type AgendaItem = {
    id: number;
    title: string;
    location: string | null;
    start_datetime: string;
    end_datetime: string;
    posko?: { id: number; nama_posko: string } | null;
};

type PoskoItem = {
    id: number;
    nama_posko: string;
    desa: string;
    kecamatan: string;
    radius_meter: number;
    anggota_count: number;
    program_kerjas_count: number;
    dpl?: { id: number; name: string } | null;
};

type PresensiItem = {
    id: number;
    check_in_at: string | null;
    check_out_at: string | null;
    distance_meter: number;
    status: string;
} | null;

defineProps<{
    ringkasan: Ringkasan;
    agendaMendatang: AgendaItem[];
    daftarPosko: PoskoItem[];
    presensiSayaHariIni: PresensiItem;
}>();

const page = usePage();
const user = computed(() => page.props.auth.user);
const peran = computed(() => page.props.auth.peran);
</script>

<template>
    <Head title="Dasbor Sistem KKNM" />

    <div class="space-y-6">
        <div
            class="flex flex-wrap items-center justify-between gap-4 rounded-xl border bg-card p-5"
        >
            <div>
                <h1 class="text-2xl font-bold tracking-tight">
                    Selamat Datang, {{ user.name }}
                </h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Peran:
                    <strong class="uppercase">{{
                        user.custom_role?.display_name ?? peran ?? '-'
                    }}</strong>
                    <span v-if="user.posko">
                        • {{ user.posko.nama_posko }}
                    </span>
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <Link
                    v-if="peran === 'mahasiswa' || peran === 'admin'"
                    :href="PresensiGeofencingController.tampilkan()"
                >
                    <v-btn color="primary" prepend-icon="mdi-qrcode-scan">
                        Presensi Sekarang
                    </v-btn>
                </Link>
                <Link
                    v-if="peran === 'mahasiswa' || peran === 'admin'"
                    :href="KelolaLogbookHarianController.tampilkan()"
                >
                    <v-btn variant="tonal" prepend-icon="mdi-book-edit">
                        Isi Logbook
                    </v-btn>
                </Link>
                <Link
                    v-if="peran === 'dpl' || peran === 'admin'"
                    :href="MonitoringEvaluasiDplController.tampilkan()"
                >
                    <v-btn color="secondary" prepend-icon="mdi-clipboard-check">
                        Monitoring DPL
                    </v-btn>
                </Link>
            </div>
        </div>

        <v-row>
            <v-col cols="12" sm="6" lg="3">
                <v-card variant="outlined" class="pa-4">
                    <div class="text-caption text-medium-emphasis">
                        Saldo Kas Posko
                    </div>
                    <div class="text-h6 font-weight-bold mt-1 text-primary">
                        {{ formatRupiah(ringkasan.saldoKas) }}
                    </div>
                    <div class="text-caption text-medium-emphasis mt-1">
                        Masuk {{ formatRupiah(ringkasan.totalPemasukan) }} •
                        Keluar {{ formatRupiah(ringkasan.totalPengeluaran) }}
                    </div>
                </v-card>
            </v-col>

            <v-col cols="12" sm="6" lg="3">
                <v-card variant="outlined" class="pa-4">
                    <div class="text-caption text-medium-emphasis">
                        Presensi Hari Ini
                    </div>
                    <div class="text-h6 font-weight-bold mt-1">
                        {{ ringkasan.presensiHariIni }} Mahasiswa
                    </div>
                    <div
                        v-if="presensiSayaHariIni"
                        class="text-caption text-success mt-1"
                    >
                        Anda: Masuk
                        {{ formatWaktu(presensiSayaHariIni.check_in_at) }}
                        <span v-if="presensiSayaHariIni.check_out_at">
                            • Pulang
                            {{ formatWaktu(presensiSayaHariIni.check_out_at) }}
                        </span>
                    </div>
                    <div
                        v-else-if="peran !== 'dpl'"
                        class="text-caption text-warning mt-1"
                    >
                        Anda belum presensi hari ini
                    </div>
                </v-card>
            </v-col>

            <v-col cols="12" sm="6" lg="3">
                <v-card variant="outlined" class="pa-4">
                    <div class="text-caption text-medium-emphasis">
                        Logbook Menunggu Validasi
                    </div>
                    <div class="text-h6 font-weight-bold text-warning mt-1">
                        {{ ringkasan.logbookMenunggu }}
                    </div>
                    <div class="text-caption text-medium-emphasis mt-1">
                        Tagihan kas belum lunas:
                        {{ ringkasan.tagihanBelumLunas }}
                    </div>
                </v-card>
            </v-col>

            <v-col cols="12" sm="6" lg="3">
                <v-card variant="outlined" class="pa-4">
                    <div class="text-caption text-medium-emphasis">
                        Rata-rata Progres Proker
                    </div>
                    <div class="text-h6 font-weight-bold text-success mt-1">
                        {{ ringkasan.rataProgresProker }}%
                    </div>
                    <v-progress-linear
                        :model-value="ringkasan.rataProgresProker"
                        color="success"
                        height="6"
                        rounded
                        class="mt-2"
                    />
                </v-card>
            </v-col>
        </v-row>

        <v-row>
            <v-col cols="12" md="7">
                <v-card variant="outlined">
                    <v-card-title
                        class="d-flex align-center justify-space-between ga-2 flex-wrap"
                    >
                        <span>Posko dalam Ruang Lingkup Anda</span>
                        <v-chip size="small" color="primary">
                            {{ daftarPosko.length }} Posko
                        </v-chip>
                    </v-card-title>
                    <v-table density="comfortable">
                        <thead>
                            <tr>
                                <th>Posko</th>
                                <th>Wilayah</th>
                                <th>DPL</th>
                                <th>Anggota</th>
                                <th>Proker</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="posko in daftarPosko" :key="posko.id">
                                <td class="font-weight-medium">
                                    {{ posko.nama_posko }}
                                </td>
                                <td>
                                    Desa {{ posko.desa }}, Kec.
                                    {{ posko.kecamatan }}
                                </td>
                                <td>{{ posko.dpl?.name ?? '-' }}</td>
                                <td>{{ posko.anggota_count }}</td>
                                <td>{{ posko.program_kerjas_count }}</td>
                            </tr>
                            <tr v-if="daftarPosko.length === 0">
                                <td
                                    colspan="5"
                                    class="text-medium-emphasis text-center"
                                >
                                    Belum ada posko terdaftar.
                                </td>
                            </tr>
                        </tbody>
                    </v-table>
                </v-card>
            </v-col>

            <v-col cols="12" md="5">
                <v-card variant="outlined">
                    <v-card-title
                        class="d-flex align-center justify-space-between ga-2 flex-wrap"
                    >
                        <span>Agenda Mendatang</span>
                        <Link
                            :href="KelolaKalenderAgendaController.tampilkan()"
                        >
                            <v-btn size="small" variant="text">
                                Lihat Kalender
                            </v-btn>
                        </Link>
                    </v-card-title>
                    <v-list lines="two">
                        <v-list-item
                            v-for="agenda in agendaMendatang"
                            :key="agenda.id"
                            :title="agenda.title"
                            :subtitle="`${formatTanggalJam(agenda.start_datetime)} • ${agenda.location ?? agenda.posko?.nama_posko ?? '-'}`"
                            prepend-icon="mdi-calendar-clock"
                        />
                        <v-list-item
                            v-if="agendaMendatang.length === 0"
                            title="Belum ada agenda mendatang"
                            subtitle="Tambahkan agenda pada halaman Kalender Agenda."
                        />
                    </v-list>
                </v-card>
            </v-col>
        </v-row>
    </div>
</template>
