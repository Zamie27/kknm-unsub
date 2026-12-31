<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { nextTick, onBeforeUnmount, ref, watch } from 'vue';
import AturKonfigurasiPoskoController from '@/actions/App/Http/Controllers/AturKonfigurasiPoskoController';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Konfigurasi Posko',
                href: AturKonfigurasiPoskoController.tampilkan(),
            },
        ],
    },
});

type DplItem = {
    id: number;
    name: string;
    email: string;
    npm_or_nidn: string | null;
};

type PoskoItem = {
    id: number;
    dpl_id: number | null;
    nama_posko: string;
    desa: string;
    kecamatan: string;
    latitude: number;
    longitude: number;
    radius_meter: number;
    jam_masuk: string;
    jam_pulang: string;
    toleransi_masuk_sebelum_menit: number;
    toleransi_masuk_sesudah_menit: number;
    toleransi_pulang_sesudah_menit: number;
    batas_akurasi_gps_meter: number;
    wajib_passkey: boolean;
    anggota_count: number;
    divisions_count: number;
    dpl?: DplItem | null;
};

defineProps<{
    daftarPosko: PoskoItem[];
    daftarDpl: DplItem[];
}>();

const dialogTerbuka = ref(false);
const modeEditId = ref<number | null>(null);
const mapContainer = ref<HTMLElement | null>(null);
let mapInstance: L.Map | null = null;
let markerInstance: L.CircleMarker | null = null;
let radiusCircle: L.Circle | null = null;

const form = useForm({
    dpl_id: null as number | null,
    nama_posko: '',
    desa: '',
    kecamatan: '',
    latitude: -6.5715,
    longitude: 107.7587,
    radius_meter: 50,
    jam_masuk: '08:00',
    jam_pulang: '19:00',
    toleransi_masuk_sebelum_menit: 120,
    toleransi_masuk_sesudah_menit: 60,
    toleransi_pulang_sesudah_menit: 180,
    batas_akurasi_gps_meter: 100,
    wajib_passkey: false,
});

function hancurkanPeta(): void {
    if (mapInstance) {
        mapInstance.remove();
        mapInstance = null;
        markerInstance = null;
        radiusCircle = null;
    }
}

function perbaruiOverlayPeta(): void {
    if (!mapInstance) return;
    const latLng: [number, number] = [
        Number(form.latitude),
        Number(form.longitude),
    ];
    if (markerInstance) {
        markerInstance.setLatLng(latLng);
    } else {
        markerInstance = L.circleMarker(latLng, {
            radius: 7,
            color: '#0f766e',
            fillColor: '#0f766e',
            fillOpacity: 1,
        }).addTo(mapInstance);
    }
    if (radiusCircle) {
        radiusCircle.setLatLng(latLng);
        radiusCircle.setRadius(Number(form.radius_meter) || 50);
    } else {
        radiusCircle = L.circle(latLng, {
            radius: Number(form.radius_meter) || 50,
            color: '#0f766e',
            fillColor: '#14b8a6',
            fillOpacity: 0.2,
        }).addTo(mapInstance);
    }
}

async function inisialisasiPeta(): Promise<void> {
    await nextTick();
    if (!mapContainer.value) return;
    hancurkanPeta();
    mapInstance = L.map(mapContainer.value).setView(
        [Number(form.latitude), Number(form.longitude)],
        17,
    );
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap',
    }).addTo(mapInstance);
    perbaruiOverlayPeta();
    mapInstance.on('click', (e: L.LeafletMouseEvent) => {
        form.latitude = Number(e.latlng.lat.toFixed(7));
        form.longitude = Number(e.latlng.lng.toFixed(7));
        perbaruiOverlayPeta();
    });
}

watch(
    () => [form.latitude, form.longitude, form.radius_meter],
    () => perbaruiOverlayPeta(),
);

watch(dialogTerbuka, (terbuka) => {
    if (terbuka) {
        setTimeout(() => void inisialisasiPeta(), 200);
    } else {
        hancurkanPeta();
    }
});

onBeforeUnmount(hancurkanPeta);

function bukaTambah(): void {
    modeEditId.value = null;
    form.reset();
    form.clearErrors();
    dialogTerbuka.value = true;
}

function bukaEdit(posko: PoskoItem): void {
    modeEditId.value = posko.id;
    form.dpl_id = posko.dpl_id;
    form.nama_posko = posko.nama_posko;
    form.desa = posko.desa;
    form.kecamatan = posko.kecamatan;
    form.latitude = posko.latitude;
    form.longitude = posko.longitude;
    form.radius_meter = posko.radius_meter;
    form.jam_masuk = posko.jam_masuk.slice(0, 5);
    form.jam_pulang = posko.jam_pulang.slice(0, 5);
    form.toleransi_masuk_sebelum_menit = posko.toleransi_masuk_sebelum_menit;
    form.toleransi_masuk_sesudah_menit = posko.toleransi_masuk_sesudah_menit;
    form.toleransi_pulang_sesudah_menit = posko.toleransi_pulang_sesudah_menit;
    form.batas_akurasi_gps_meter = posko.batas_akurasi_gps_meter;
    form.wajib_passkey = posko.wajib_passkey;
    form.clearErrors();
    dialogTerbuka.value = true;
}

function simpanForm(): void {
    const opsi = {
        preserveScroll: true,
        onSuccess: () => {
            dialogTerbuka.value = false;
        },
    };
    if (modeEditId.value) {
        form.put(
            AturKonfigurasiPoskoController.perbarui.url(modeEditId.value),
            opsi,
        );
    } else {
        form.post(AturKonfigurasiPoskoController.simpan.url(), opsi);
    }
}

function hapusPosko(posko: PoskoItem): void {
    if (!confirm(`Hapus posko "${posko.nama_posko}" beserta data terkaitnya?`))
        return;
    router.delete(AturKonfigurasiPoskoController.hapus.url(posko.id), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Konfigurasi Posko & Geofencing" />

    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold">
                    Konfigurasi Posko &amp; Geofencing
                </h1>
                <p class="text-sm text-muted-foreground">
                    Atur titik GPS, radius Haversine, jam presensi minim jeda,
                    DPL pembina, dan kewajiban Passkey.
                </p>
            </div>
            <v-btn color="primary" prepend-icon="mdi-plus" @click="bukaTambah">
                Tambah Posko
            </v-btn>
        </div>

        <v-card variant="outlined">
            <v-table>
                <thead>
                    <tr>
                        <th>Posko</th>
                        <th>Wilayah</th>
                        <th>DPL Pembina</th>
                        <th>Koordinat &amp; Radius</th>
                        <th>Jam Presensi</th>
                        <th>Passkey</th>
                        <th>Anggota</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="posko in daftarPosko" :key="posko.id">
                        <td class="font-weight-medium">
                            {{ posko.nama_posko }}
                        </td>
                        <td>
                            Desa {{ posko.desa }}, Kec. {{ posko.kecamatan }}
                        </td>
                        <td>{{ posko.dpl?.name ?? 'Belum ditentukan' }}</td>
                        <td class="text-caption">
                            {{ posko.latitude.toFixed(5) }},
                            {{ posko.longitude.toFixed(5) }}
                            <br />
                            <v-chip size="x-small" color="primary" class="mt-1">
                                Radius {{ posko.radius_meter }}m • GPS &le;
                                {{ posko.batas_akurasi_gps_meter }}m
                            </v-chip>
                        </td>
                        <td class="text-caption">
                            Masuk {{ posko.jam_masuk.slice(0, 5) }} (-{{
                                posko.toleransi_masuk_sebelum_menit
                            }}m/+{{ posko.toleransi_masuk_sesudah_menit }}m)
                            <br />
                            Pulang {{ posko.jam_pulang.slice(0, 5) }} (+{{
                                posko.toleransi_pulang_sesudah_menit
                            }}m)
                        </td>
                        <td>
                            <v-chip
                                size="small"
                                :color="
                                    posko.wajib_passkey ? 'success' : 'default'
                                "
                            >
                                {{ posko.wajib_passkey ? 'Wajib' : 'Opsional' }}
                            </v-chip>
                        </td>
                        <td>{{ posko.anggota_count }}</td>
                        <td class="text-right">
                            <v-btn
                                icon="mdi-pencil"
                                size="small"
                                variant="text"
                                @click="bukaEdit(posko)"
                            />
                            <v-btn
                                icon="mdi-delete"
                                size="small"
                                variant="text"
                                color="error"
                                @click="hapusPosko(posko)"
                            />
                        </td>
                    </tr>
                </tbody>
            </v-table>
        </v-card>

        <v-dialog v-model="dialogTerbuka" max-width="820" persistent>
            <v-card>
                <v-card-title>
                    {{
                        modeEditId
                            ? 'Edit Konfigurasi Posko'
                            : 'Tambah Posko Baru'
                    }}
                </v-card-title>
                <v-card-text>
                    <v-form @submit.prevent="simpanForm">
                        <v-row dense>
                            <v-col cols="12" md="6">
                                <v-text-field
                                    v-model="form.nama_posko"
                                    label="Nama Posko"
                                    :error-messages="form.errors.nama_posko"
                                    required
                                />
                            </v-col>
                            <v-col cols="12" md="6">
                                <v-select
                                    v-model="form.dpl_id"
                                    :items="daftarDpl"
                                    item-title="name"
                                    item-value="id"
                                    label="DPL Pembina"
                                    clearable
                                    :error-messages="form.errors.dpl_id"
                                />
                            </v-col>
                            <v-col cols="12" md="6">
                                <v-text-field
                                    v-model="form.desa"
                                    label="Desa"
                                    :error-messages="form.errors.desa"
                                    required
                                />
                            </v-col>
                            <v-col cols="12" md="6">
                                <v-text-field
                                    v-model="form.kecamatan"
                                    label="Kecamatan"
                                    :error-messages="form.errors.kecamatan"
                                    required
                                />
                            </v-col>
                            <v-col cols="12">
                                <div
                                    class="text-caption text-medium-emphasis mb-1"
                                >
                                    Klik pada peta untuk memilih titik pusat
                                    geofencing posko:
                                </div>
                                <div
                                    ref="mapContainer"
                                    class="h-60 w-full rounded-lg border"
                                />
                            </v-col>
                            <v-col cols="12" sm="4">
                                <v-text-field
                                    v-model.number="form.latitude"
                                    label="Latitude"
                                    type="number"
                                    step="0.000001"
                                    :error-messages="form.errors.latitude"
                                />
                            </v-col>
                            <v-col cols="12" sm="4">
                                <v-text-field
                                    v-model.number="form.longitude"
                                    label="Longitude"
                                    type="number"
                                    step="0.000001"
                                    :error-messages="form.errors.longitude"
                                />
                            </v-col>
                            <v-col cols="12" sm="4">
                                <v-text-field
                                    v-model.number="form.radius_meter"
                                    label="Radius (meter)"
                                    type="number"
                                    :error-messages="form.errors.radius_meter"
                                />
                            </v-col>
                            <v-col cols="6" sm="3">
                                <v-text-field
                                    v-model="form.jam_masuk"
                                    label="Jam Masuk"
                                    type="time"
                                />
                            </v-col>
                            <v-col cols="6" sm="3">
                                <v-text-field
                                    v-model="form.jam_pulang"
                                    label="Jam Pulang"
                                    type="time"
                                />
                            </v-col>
                            <v-col cols="4" sm="2">
                                <v-text-field
                                    v-model.number="
                                        form.toleransi_masuk_sebelum_menit
                                    "
                                    label="Pra-Masuk (m)"
                                    type="number"
                                />
                            </v-col>
                            <v-col cols="4" sm="2">
                                <v-text-field
                                    v-model.number="
                                        form.toleransi_masuk_sesudah_menit
                                    "
                                    label="Telat (m)"
                                    type="number"
                                />
                            </v-col>
                            <v-col cols="4" sm="2">
                                <v-text-field
                                    v-model.number="
                                        form.toleransi_pulang_sesudah_menit
                                    "
                                    label="Pulang (m)"
                                    type="number"
                                />
                            </v-col>
                            <v-col cols="12" sm="6">
                                <v-text-field
                                    v-model.number="
                                        form.batas_akurasi_gps_meter
                                    "
                                    label="Batas Akurasi GPS Maksimal (meter)"
                                    type="number"
                                />
                            </v-col>
                            <v-col cols="12" sm="6" class="d-flex align-center">
                                <v-switch
                                    v-model="form.wajib_passkey"
                                    color="primary"
                                    label="Wajibkan Passkey saat Presensi"
                                    hide-details
                                />
                            </v-col>
                        </v-row>
                    </v-form>
                </v-card-text>
                <v-card-actions>
                    <v-spacer />
                    <v-btn variant="text" @click="dialogTerbuka = false">
                        Batal
                    </v-btn>
                    <v-btn
                        color="primary"
                        :loading="form.processing"
                        @click="simpanForm"
                    >
                        Simpan
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>
    </div>
</template>
