<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import MonitoringEvaluasiDplController from '@/actions/App/Http/Controllers/MonitoringEvaluasiDplController';
import { formatTanggal, formatWaktu } from '@/lib/format';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Monitoring DPL',
                href: MonitoringEvaluasiDplController.tampilkan(),
            },
        ],
    },
});

type PoskoOpsi = {
    id: number;
    nama_posko: string;
    desa: string;
    kecamatan: string;
    radius_meter: number;
};

type RekapItem = {
    id: number;
    name: string;
    npm_or_nidn: string | null;
    divisi: string;
    device_terikat: boolean;
    total_hadir: number;
    total_terlambat: number;
    total_presensi: number;
    total_logbook: number;
    logbook_disetujui: number;
};

type LogbookItem = {
    id: number;
    date: string;
    title: string;
    activity_description: string;
    verification_status: 'pending' | 'approved' | 'rejected';
    dpl_note: string | null;
    user?: { id: number; name: string; npm_or_nidn: string | null } | null;
};

type PresensiItem = {
    id: number;
    date: string;
    check_in_at: string | null;
    check_out_at: string | null;
    distance_meter: number;
    akurasi_meter: number | null;
    passkey_verified: boolean;
    status: string;
    user?: { id: number; name: string; npm_or_nidn: string | null } | null;
};

const props = defineProps<{
    daftarPosko: PoskoOpsi[];
    poskoAktifId: number | null;
    filterStatus: string | null;
    rekapKehadiran: RekapItem[];
    daftarLogbook: LogbookItem[];
    riwayatPresensi: PresensiItem[];
}>();

const tabAktif = ref('logbook');
const dialogValidasi = ref(false);
const logbookTerpilih = ref<LogbookItem | null>(null);

const formValidasi = useForm({
    verification_status: 'approved' as 'approved' | 'rejected',
    dpl_note: '',
});

function gantiFilter(poskoId: number | null, status: string | null): void {
    const query: Record<string, string | number> = {};
    if (poskoId) query.posko_id = poskoId;
    if (status) query.status = status;
    router.get(
        MonitoringEvaluasiDplController.tampilkan.url({ query }),
        {},
        { preserveState: true },
    );
}

function bukaValidasi(
    item: LogbookItem,
    status: 'approved' | 'rejected',
): void {
    logbookTerpilih.value = item;
    formValidasi.verification_status = status;
    formValidasi.dpl_note = item.dpl_note ?? '';
    dialogValidasi.value = true;
}

function kirimValidasi(): void {
    if (!logbookTerpilih.value) return;
    formValidasi.patch(
        MonitoringEvaluasiDplController.validasiLogbook.url(
            logbookTerpilih.value.id,
        ),
        {
            preserveScroll: true,
            onSuccess: () => {
                dialogValidasi.value = false;
            },
        },
    );
}
</script>

<template>
    <Head title="Monitoring & Evaluasi DPL" />

    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold">
                    Monitoring &amp; Evaluasi DPL
                </h1>
                <p class="text-sm text-muted-foreground">
                    Pantau rekap presensi anti-fraud dan validasi logbook
                    mahasiswa pada tiap posko binaan.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <v-select
                    :model-value="poskoAktifId"
                    :items="daftarPosko"
                    item-title="nama_posko"
                    item-value="id"
                    label="Posko Binaan"
                    hide-details
                    style="min-width: 220px"
                    @update:model-value="(v) => gantiFilter(v, filterStatus)"
                />
                <v-btn
                    v-if="poskoAktifId"
                    color="primary"
                    variant="tonal"
                    prepend-icon="mdi-file-pdf-box"
                    :href="
                        MonitoringEvaluasiDplController.eksporPdf.url({
                            query: { posko_id: poskoAktifId },
                        })
                    "
                    target="_blank"
                >
                    Ekspor Laporan PDF
                </v-btn>
            </div>
        </div>

        <v-tabs v-model="tabAktif" color="primary">
            <v-tab value="logbook">
                Validasi Logbook ({{ daftarLogbook.length }})
            </v-tab>
            <v-tab value="rekap">
                Rekap Mahasiswa ({{ rekapKehadiran.length }})
            </v-tab>
            <v-tab value="audit">
                Audit Presensi ({{ riwayatPresensi.length }})
            </v-tab>
        </v-tabs>

        <v-window v-model="tabAktif">
            <v-window-item value="logbook">
                <div class="mb-3 flex justify-end pt-2">
                    <v-select
                        :model-value="filterStatus"
                        :items="[
                            { title: 'Menunggu', value: 'pending' },
                            { title: 'Disetujui', value: 'approved' },
                            { title: 'Ditolak', value: 'rejected' },
                        ]"
                        label="Filter Status"
                        clearable
                        hide-details
                        style="max-width: 200px"
                        @update:model-value="
                            (v) => gantiFilter(poskoAktifId, v)
                        "
                    />
                </div>
                <v-card variant="outlined">
                    <v-table>
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Mahasiswa</th>
                                <th>Kegiatan</th>
                                <th>Status</th>
                                <th class="text-right">Validasi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="item in daftarLogbook" :key="item.id">
                                <td>{{ formatTanggal(item.date) }}</td>
                                <td>
                                    <div class="font-weight-medium">
                                        {{ item.user?.name ?? '-' }}
                                    </div>
                                    <div
                                        class="text-caption text-medium-emphasis"
                                    >
                                        {{ item.user?.npm_or_nidn ?? '-' }}
                                    </div>
                                </td>
                                <td>
                                    <div class="font-weight-medium">
                                        {{ item.title }}
                                    </div>
                                    <div
                                        class="text-caption text-medium-emphasis"
                                    >
                                        {{ item.activity_description }}
                                    </div>
                                    <div
                                        v-if="item.dpl_note"
                                        class="text-caption mt-1 text-primary"
                                    >
                                        Catatan: {{ item.dpl_note }}
                                    </div>
                                </td>
                                <td>
                                    <v-chip
                                        size="small"
                                        :color="
                                            item.verification_status ===
                                            'approved'
                                                ? 'success'
                                                : item.verification_status ===
                                                    'rejected'
                                                  ? 'error'
                                                  : 'warning'
                                        "
                                    >
                                        {{ item.verification_status }}
                                    </v-chip>
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    <v-btn
                                        size="small"
                                        color="success"
                                        variant="tonal"
                                        class="mr-1"
                                        @click="bukaValidasi(item, 'approved')"
                                    >
                                        Setujui
                                    </v-btn>
                                    <v-btn
                                        size="small"
                                        color="error"
                                        variant="tonal"
                                        @click="bukaValidasi(item, 'rejected')"
                                    >
                                        Tolak
                                    </v-btn>
                                </td>
                            </tr>
                            <tr v-if="daftarLogbook.length === 0">
                                <td
                                    colspan="5"
                                    class="text-medium-emphasis text-center"
                                >
                                    Tidak ada data logbook.
                                </td>
                            </tr>
                        </tbody>
                    </v-table>
                </v-card>
            </v-window-item>

            <v-window-item value="rekap">
                <v-card variant="outlined" class="mt-2">
                    <v-table>
                        <thead>
                            <tr>
                                <th>Mahasiswa</th>
                                <th>Divisi</th>
                                <th>Hadir</th>
                                <th>Terlambat</th>
                                <th>Logbook Disetujui</th>
                                <th>Ikatan Perangkat</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="m in rekapKehadiran" :key="m.id">
                                <td>
                                    <div class="font-weight-medium">
                                        {{ m.name }}
                                    </div>
                                    <div
                                        class="text-caption text-medium-emphasis"
                                    >
                                        {{ m.npm_or_nidn ?? '-' }}
                                    </div>
                                </td>
                                <td>{{ m.divisi }}</td>
                                <td>{{ m.total_hadir }}</td>
                                <td>{{ m.total_terlambat }}</td>
                                <td>
                                    {{ m.logbook_disetujui }} /
                                    {{ m.total_logbook }}
                                </td>
                                <td>
                                    <v-chip
                                        size="small"
                                        :color="
                                            m.device_terikat
                                                ? 'success'
                                                : 'default'
                                        "
                                    >
                                        {{
                                            m.device_terikat
                                                ? 'Terikat'
                                                : 'Belum'
                                        }}
                                    </v-chip>
                                </td>
                            </tr>
                        </tbody>
                    </v-table>
                </v-card>
            </v-window-item>

            <v-window-item value="audit">
                <v-card variant="outlined" class="mt-2">
                    <v-table>
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Mahasiswa</th>
                                <th>Masuk / Pulang</th>
                                <th>Jarak (m)</th>
                                <th>Akurasi GPS</th>
                                <th>Passkey</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="p in riwayatPresensi" :key="p.id">
                                <td>{{ formatTanggal(p.date) }}</td>
                                <td>{{ p.user?.name ?? '-' }}</td>
                                <td>
                                    {{ formatWaktu(p.check_in_at) }} /
                                    {{ formatWaktu(p.check_out_at) }}
                                </td>
                                <td>{{ Math.round(p.distance_meter) }} m</td>
                                <td>
                                    {{
                                        p.akurasi_meter
                                            ? `±${Math.round(p.akurasi_meter)}m`
                                            : '-'
                                    }}
                                </td>
                                <td>
                                    {{ p.passkey_verified ? 'Ya' : 'Tidak' }}
                                </td>
                                <td>
                                    <v-chip
                                        size="small"
                                        :color="
                                            p.status === 'terlambat'
                                                ? 'warning'
                                                : 'success'
                                        "
                                    >
                                        {{ p.status }}
                                    </v-chip>
                                </td>
                            </tr>
                        </tbody>
                    </v-table>
                </v-card>
            </v-window-item>
        </v-window>

        <v-dialog v-model="dialogValidasi" max-width="500">
            <v-card>
                <v-card-title>
                    {{
                        formValidasi.verification_status === 'approved'
                            ? 'Setujui Logbook'
                            : 'Tolak Logbook'
                    }}
                </v-card-title>
                <v-card-text>
                    <div class="text-body-2 font-weight-medium mb-3">
                        {{ logbookTerpilih?.title }}
                    </div>
                    <v-textarea
                        v-model="formValidasi.dpl_note"
                        label="Catatan Evaluasi DPL (opsional)"
                        rows="3"
                        :error-messages="formValidasi.errors.dpl_note"
                    />
                </v-card-text>
                <v-card-actions>
                    <v-spacer />
                    <v-btn variant="text" @click="dialogValidasi = false">
                        Batal
                    </v-btn>
                    <v-btn
                        :color="
                            formValidasi.verification_status === 'approved'
                                ? 'success'
                                : 'error'
                        "
                        :loading="formValidasi.processing"
                        @click="kirimValidasi"
                    >
                        Simpan Keputusan
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>
    </div>
</template>
