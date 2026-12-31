<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { usePasskeyVerify } from '@laravel/passkeys/vue';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import PresensiGeofencingController from '@/actions/App/Http/Controllers/PresensiGeofencingController';
import {
    index as confirmOptions,
    store as confirmStore,
} from '@/actions/Laravel/Passkeys/Http/Controllers/PasskeyConfirmationController';
import { formatTanggal, formatWaktu } from '@/lib/format';
import { edit as securityEdit } from '@/routes/security';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Presensi Geofencing',
                href: PresensiGeofencingController.tampilkan(),
            },
        ],
    },
});

type PengaturanPosko = {
    id: number;
    nama_posko: string;
    desa: string;
    kecamatan: string;
    latitude: number;
    longitude: number;
    radius_meter: number;
    jam_masuk: string;
    jam_pulang: string;
    batas_akurasi_gps_meter: number;
    wajib_passkey: boolean;
} | null;

type AttendanceItem = {
    id: number;
    date: string;
    check_in_at: string | null;
    check_out_at: string | null;
    distance_meter: number;
    akurasi_meter: number | null;
    passkey_verified: boolean;
    status: string;
};

const props = defineProps<{
    pengaturanPosko: PengaturanPosko;
    presensiHariIni: AttendanceItem | null;
    riwayatPresensi: AttendanceItem[];
    tokenAwal: string | null;
    tipeAwal: string;
    perangkatTerdaftar: string | null;
    punyaPasskey: boolean;
    passkeyTerkonfirmasi: boolean;
    jadwalPresensi: { masuk: string; pulang: string } | null;
}>();

const DEVICE_STORAGE_KEY = 'kknm_unsub_device_id';

function ambilAtauBuatDeviceId(): string {
    if (typeof window === 'undefined') return 'server-device';
    let id = window.localStorage.getItem(DEVICE_STORAGE_KEY);
    if (!id) {
        id =
            typeof crypto !== 'undefined' && 'randomUUID' in crypto
                ? crypto.randomUUID()
                : `dev-${Date.now()}-${Math.random().toString(36).slice(2, 10)}`;
        window.localStorage.setItem(DEVICE_STORAGE_KEY, id);
    }
    return id;
}

const passkeyLokalTerkonfirmasi = ref(props.passkeyTerkonfirmasi);
const statusGps = ref('Mengambil lokasi GPS...');
const galatGps = ref<string | null>(null);
const kameraAktif = ref(false);
const mapContainer = ref<HTMLElement | null>(null);
let mapInstance: L.Map | null = null;
let userMarker: L.CircleMarker | null = null;
let geoWatchId: number | null = null;
let qrScanner: import('html5-qrcode').Html5Qrcode | null = null;

const form = useForm({
    token: props.tokenAwal ?? '',
    tipe: props.tipeAwal === 'pulang' ? 'pulang' : 'masuk',
    latitude: 0,
    longitude: 0,
    akurasi_meter: 0,
    device_id: ambilAtauBuatDeviceId(),
});

const perluKonfirmasiPasskey = computed(
    () =>
        (props.punyaPasskey || Boolean(props.pengaturanPosko?.wajib_passkey)) &&
        !passkeyLokalTerkonfirmasi.value,
);

const {
    verify: konfirmasiPasskey,
    isLoading: sedangKonfirmasiPasskey,
    error: galatPasskey,
    isSupported: passkeyDidukung,
} = usePasskeyVerify({
    routes: {
        options: confirmOptions().url,
        submit: confirmStore().url,
    },
    onSuccess: () => {
        passkeyLokalTerkonfirmasi.value = true;
        router.reload({ only: ['passkeyTerkonfirmasi'] });
    },
});

function hitungJarakMeter(
    lat1: number,
    lon1: number,
    lat2: number,
    lon2: number,
): number {
    const R = 6371000;
    const toRad = (d: number) => (d * Math.PI) / 180;
    const dLat = toRad(lat2 - lat1);
    const dLon = toRad(lon2 - lon1);
    const a =
        Math.sin(dLat / 2) ** 2 +
        Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLon / 2) ** 2;
    return R * (2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)));
}

const estimasiJarak = computed(() => {
    if (!props.pengaturanPosko || !form.latitude || !form.longitude)
        return null;
    return Math.round(
        hitungJarakMeter(
            form.latitude,
            form.longitude,
            props.pengaturanPosko.latitude,
            props.pengaturanPosko.longitude,
        ),
    );
});

const dalamRadius = computed(
    () =>
        estimasiJarak.value !== null &&
        props.pengaturanPosko !== null &&
        estimasiJarak.value <= props.pengaturanPosko.radius_meter,
);

function inisialisasiPeta(): void {
    if (!mapContainer.value || !props.pengaturanPosko) return;
    const pusat: [number, number] = [
        props.pengaturanPosko.latitude,
        props.pengaturanPosko.longitude,
    ];
    mapInstance = L.map(mapContainer.value).setView(pusat, 17);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap',
    }).addTo(mapInstance);

    L.circleMarker(pusat, {
        radius: 6,
        color: '#0f766e',
        fillColor: '#0f766e',
        fillOpacity: 1,
    })
        .bindPopup(`Posko ${props.pengaturanPosko.nama_posko}`)
        .addTo(mapInstance);

    L.circle(pusat, {
        radius: props.pengaturanPosko.radius_meter,
        color: '#0f766e',
        fillColor: '#14b8a6',
        fillOpacity: 0.2,
    }).addTo(mapInstance);
}

function mulaiGps(): void {
    if (typeof navigator === 'undefined' || !navigator.geolocation) {
        galatGps.value = 'Perangkat/browser tidak mendukung Geolocation.';
        return;
    }
    galatGps.value = null;
    statusGps.value = 'Mencari koordinat GPS akurat...';
    geoWatchId = navigator.geolocation.watchPosition(
        (pos) => {
            form.latitude = Number(pos.coords.latitude.toFixed(7));
            form.longitude = Number(pos.coords.longitude.toFixed(7));
            form.akurasi_meter = Math.round(pos.coords.accuracy);
            statusGps.value = `Terkunci (±${form.akurasi_meter}m)`;
            galatGps.value = null;
            if (mapInstance) {
                const posisi: [number, number] = [
                    form.latitude,
                    form.longitude,
                ];
                if (userMarker) {
                    userMarker.setLatLng(posisi);
                } else {
                    userMarker = L.circleMarker(posisi, {
                        radius: 7,
                        color: '#2563eb',
                        fillColor: '#3b82f6',
                        fillOpacity: 1,
                    })
                        .bindPopup('Lokasi Anda')
                        .addTo(mapInstance);
                }
            }
        },
        (err) => {
            galatGps.value = `Gagal membaca GPS: ${err.message}`;
            statusGps.value = 'GPS tidak aktif';
        },
        { enableHighAccuracy: true, timeout: 15000, maximumAge: 5000 },
    );
}

async function mulaiKamera(): Promise<void> {
    if (kameraAktif.value) return;
    try {
        const { Html5Qrcode } = await import('html5-qrcode');
        qrScanner = new Html5Qrcode('pembaca-qr');
        kameraAktif.value = true;
        await qrScanner.start(
            { facingMode: 'environment' },
            { fps: 10, qrbox: { width: 220, height: 220 } },
            (decodedText) => {
                try {
                    const url = new URL(decodedText);
                    const tokenParam = url.searchParams.get('token');
                    const tipeParam = url.searchParams.get('tipe');
                    form.token = tokenParam ?? decodedText;
                    if (tipeParam === 'masuk' || tipeParam === 'pulang') {
                        form.tipe = tipeParam;
                    }
                } catch {
                    form.token = decodedText.trim();
                }
                void hentikanKamera();
            },
            () => {
                // Abaikan frame tanpa QR
            },
        );
    } catch {
        kameraAktif.value = false;
        galatGps.value =
            'Kamera tidak dapat diakses. Anda dapat menempelkan token QR secara manual atau memindai URL fallback.';
    }
}

async function hentikanKamera(): Promise<void> {
    if (qrScanner && kameraAktif.value) {
        try {
            await qrScanner.stop();
            qrScanner.clear();
        } catch {
            // Abaikan bila sudah berhenti
        }
    }
    kameraAktif.value = false;
}

function kirimPresensi(): void {
    form.post(PresensiGeofencingController.simpan.url(), {
        preserveScroll: true,
        onSuccess: () => {
            form.token = '';
        },
    });
}

onMounted(() => {
    inisialisasiPeta();
    mulaiGps();
});

onBeforeUnmount(() => {
    if (geoWatchId !== null && typeof navigator !== 'undefined') {
        navigator.geolocation.clearWatch(geoWatchId);
    }
    void hentikanKamera();
    if (mapInstance) {
        mapInstance.remove();
        mapInstance = null;
    }
});
</script>

<template>
    <Head title="Presensi Geofencing & QR Posko" />

    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold">
                    Presensi Geofencing &amp; QR Posko
                </h1>
                <p class="text-sm text-muted-foreground">
                    Validasi lokasi Haversine, QR statis posko, ikatan
                    perangkat, dan verifikasi Passkey.
                </p>
            </div>
            <v-btn
                variant="tonal"
                color="primary"
                prepend-icon="mdi-file-pdf-box"
                :href="PresensiGeofencingController.eksporPdf.url()"
                target="_blank"
            >
                Ekspor Rekap PDF
            </v-btn>
        </div>

        <v-alert v-if="!pengaturanPosko" type="warning" variant="tonal">
            Akun Anda belum terhubung ke posko mana pun. Hubungi Administrator
            Sistem.
        </v-alert>

        <v-row v-else>
            <v-col cols="12" lg="7">
                <v-card variant="outlined" class="pa-4">
                    <div
                        class="mb-3 flex flex-wrap items-center justify-between gap-2"
                    >
                        <div>
                            <div class="text-subtitle-1 font-weight-bold">
                                Peta Radius {{ pengaturanPosko.nama_posko }}
                            </div>
                            <div class="text-caption text-medium-emphasis">
                                Radius sah &le;
                                {{ pengaturanPosko.radius_meter }}m
                                <template v-if="jadwalPresensi">
                                    • Absen masuk
                                    {{ jadwalPresensi.masuk }} • Absen pulang
                                    {{ jadwalPresensi.pulang }}
                                </template>
                                <template v-else>
                                    • Jam Masuk
                                    {{ pengaturanPosko.jam_masuk.slice(0, 5) }}
                                    • Pulang
                                    {{ pengaturanPosko.jam_pulang.slice(0, 5) }}
                                </template>
                            </div>
                        </div>
                        <v-chip
                            :color="dalamRadius ? 'success' : 'warning'"
                            size="small"
                        >
                            {{
                                estimasiJarak !== null
                                    ? `Jarak ${estimasiJarak}m`
                                    : statusGps
                            }}
                        </v-chip>
                    </div>

                    <div
                        ref="mapContainer"
                        class="h-72 w-full rounded-lg border"
                    />

                    <v-alert
                        v-if="galatGps"
                        type="error"
                        variant="tonal"
                        density="compact"
                        class="mt-3"
                    >
                        {{ galatGps }}
                    </v-alert>

                    <div
                        class="mt-3 grid grid-cols-3 gap-2 text-center text-xs"
                    >
                        <div class="rounded border p-2">
                            <div class="text-muted-foreground">Latitude</div>
                            <div class="font-mono font-semibold">
                                {{ form.latitude || '-' }}
                            </div>
                        </div>
                        <div class="rounded border p-2">
                            <div class="text-muted-foreground">Longitude</div>
                            <div class="font-mono font-semibold">
                                {{ form.longitude || '-' }}
                            </div>
                        </div>
                        <div class="rounded border p-2">
                            <div class="text-muted-foreground">Akurasi GPS</div>
                            <div class="font-mono font-semibold">
                                {{
                                    form.akurasi_meter
                                        ? `${form.akurasi_meter}m`
                                        : '-'
                                }}
                            </div>
                        </div>
                    </div>
                </v-card>
            </v-col>

            <v-col cols="12" lg="5">
                <v-card variant="outlined" class="pa-4">
                    <div class="text-subtitle-1 font-weight-bold">
                        Formulir Presensi
                    </div>

                    <v-alert
                        type="info"
                        variant="tonal"
                        density="compact"
                        class="mt-3"
                    >
                        <template v-if="perangkatTerdaftar">
                            Presensi hanya dapat dikirim dari HP yang terdaftar
                            sebagai perangkat presensi akun Anda. Login dari
                            laptop/perangkat lain tetap bebas; minta admin reset
                            perangkat bila Anda ganti HP.
                        </template>
                        <template v-else>
                            Perangkat presensi Anda belum terdaftar. Presensi
                            pertama akan mengikat HP yang dipakai saat itu
                            sebagai perangkat presensi.
                        </template>
                    </v-alert>

                    <v-alert
                        v-if="pengaturanPosko.wajib_passkey && !punyaPasskey"
                        type="warning"
                        variant="tonal"
                        density="compact"
                        class="mt-3"
                    >
                        Posko ini mewajibkan Passkey.
                        <Link :href="securityEdit()" class="underline">
                            Daftarkan Passkey di Pengaturan Keamanan
                        </Link>
                        terlebih dahulu.
                    </v-alert>

                    <v-alert
                        v-else-if="perluKonfirmasiPasskey"
                        type="info"
                        variant="tonal"
                        density="compact"
                        class="mt-3"
                    >
                        <div class="mb-2">
                            Konfirmasi identitas dengan Passkey sebelum mengirim
                            presensi (berlaku 2 menit).
                        </div>
                        <v-btn
                            v-if="passkeyDidukung"
                            size="small"
                            color="primary"
                            prepend-icon="mdi-fingerprint"
                            :loading="sedangKonfirmasiPasskey"
                            @click="konfirmasiPasskey"
                        >
                            Verifikasi Passkey
                        </v-btn>
                        <div
                            v-if="galatPasskey"
                            class="text-caption text-error mt-1"
                        >
                            {{ galatPasskey }}
                        </div>
                    </v-alert>

                    <div class="mt-4 space-y-3">
                        <v-btn-toggle
                            v-model="form.tipe"
                            mandatory
                            color="primary"
                            divided
                            class="w-full"
                        >
                            <v-btn value="masuk" class="flex-1">
                                Presensi Masuk
                            </v-btn>
                            <v-btn value="pulang" class="flex-1">
                                Presensi Pulang
                            </v-btn>
                        </v-btn-toggle>

                        <div
                            id="pembaca-qr"
                            class="overflow-hidden rounded-lg"
                        />

                        <div class="flex gap-2">
                            <v-btn
                                v-if="!kameraAktif"
                                variant="tonal"
                                prepend-icon="mdi-camera"
                                block
                                @click="mulaiKamera"
                            >
                                Pindai QR Kamera
                            </v-btn>
                            <v-btn
                                v-else
                                color="error"
                                variant="tonal"
                                prepend-icon="mdi-camera-off"
                                block
                                @click="hentikanKamera"
                            >
                                Hentikan Kamera
                            </v-btn>
                        </div>

                        <v-text-field
                            v-model="form.token"
                            label="Token QR Posko"
                            placeholder="Hasil pindai QR yang tertempel di posko atau tempel URL/token"
                            :error-messages="form.errors.token"
                        />

                        <v-alert
                            v-if="
                                form.errors.latitude ||
                                form.errors.akurasi_meter ||
                                form.errors.device_id ||
                                form.errors.tipe ||
                                (form.errors as Record<string, string>).passkey
                            "
                            type="error"
                            variant="tonal"
                            density="compact"
                        >
                            {{
                                (form.errors as Record<string, string>)
                                    .passkey ||
                                form.errors.latitude ||
                                form.errors.akurasi_meter ||
                                form.errors.device_id ||
                                form.errors.tipe
                            }}
                        </v-alert>

                        <v-btn
                            color="primary"
                            size="large"
                            block
                            prepend-icon="mdi-check-decagram"
                            :loading="form.processing"
                            :disabled="!form.token || !form.latitude"
                            @click="kirimPresensi"
                        >
                            Kirim Presensi
                            {{ form.tipe === 'masuk' ? 'Masuk' : 'Pulang' }}
                        </v-btn>
                    </div>
                </v-card>
            </v-col>
        </v-row>

        <v-card variant="outlined">
            <v-card-title>Riwayat Presensi Anda (30 Terakhir)</v-card-title>
            <v-table density="comfortable">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Masuk</th>
                        <th>Pulang</th>
                        <th>Jarak</th>
                        <th>Akurasi GPS</th>
                        <th>Passkey</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="item in riwayatPresensi" :key="item.id">
                        <td>{{ formatTanggal(item.date) }}</td>
                        <td>{{ formatWaktu(item.check_in_at) }}</td>
                        <td>{{ formatWaktu(item.check_out_at) }}</td>
                        <td>{{ Math.round(item.distance_meter) }} m</td>
                        <td>
                            {{
                                item.akurasi_meter
                                    ? `±${Math.round(item.akurasi_meter)} m`
                                    : '-'
                            }}
                        </td>
                        <td>
                            <v-chip
                                size="x-small"
                                :color="
                                    item.passkey_verified
                                        ? 'success'
                                        : 'default'
                                "
                            >
                                {{ item.passkey_verified ? 'Ya' : 'Tidak' }}
                            </v-chip>
                        </td>
                        <td>
                            <v-chip
                                size="small"
                                :color="
                                    item.status === 'terlambat'
                                        ? 'warning'
                                        : 'success'
                                "
                            >
                                {{ item.status.toUpperCase() }}
                            </v-chip>
                        </td>
                    </tr>
                    <tr v-if="riwayatPresensi.length === 0">
                        <td
                            colspan="7"
                            class="text-medium-emphasis text-center"
                        >
                            Belum ada riwayat presensi.
                        </td>
                    </tr>
                </tbody>
            </v-table>
        </v-card>
    </div>
</template>
