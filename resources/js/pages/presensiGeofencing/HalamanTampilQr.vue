<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import axios from 'axios';
import QRCode from 'qrcode';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import PresensiGeofencingController from '@/actions/App/Http/Controllers/PresensiGeofencingController';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Kiosk QR Posko',
                href: PresensiGeofencingController.tampilkanQr(),
            },
        ],
    },
});

type PoskoOpsi = {
    id: number;
    nama_posko: string;
    desa: string;
    radius_meter: number;
    jam_masuk: string;
    jam_pulang: string;
};

const props = defineProps<{
    daftarPosko: PoskoOpsi[];
    poskoAktif: PoskoOpsi | null;
    masaBerlakuDetik: number;
}>();

const poskoTerpilihId = ref<number | null>(props.poskoAktif?.id ?? null);
const tipeAktif = ref<'masuk' | 'pulang'>('masuk');
const tokenSaatIni = ref<string>('');
const urlFallback = ref<string>('');
const sisaDetik = ref<number>(0);
const memuat = ref(false);
const galat = ref<string | null>(null);
const canvasQr = ref<HTMLCanvasElement | null>(null);

let intervalHitungMundur: ReturnType<typeof setInterval> | null = null;
let intervalSegarkan: ReturnType<typeof setInterval> | null = null;

async function buatQrBaru(): Promise<void> {
    if (!poskoTerpilihId.value) return;
    memuat.value = true;
    galat.value = null;
    try {
        const res = await axios.post<{
            token: string;
            sisa_detik: number;
            url_fallback: string;
        }>(PresensiGeofencingController.buatTokenQr.url(), {
            posko_id: poskoTerpilihId.value,
            tipe: tipeAktif.value,
        });
        tokenSaatIni.value = res.data.token;
        urlFallback.value = res.data.url_fallback;
        sisaDetik.value = res.data.sisa_detik;
        if (canvasQr.value) {
            await QRCode.toCanvas(canvasQr.value, res.data.url_fallback, {
                width: 280,
                margin: 2,
            });
        }
    } catch {
        galat.value = 'Gagal membuat token QR baru.';
    } finally {
        memuat.value = false;
    }
}

function gantiPosko(poskoId: number): void {
    poskoTerpilihId.value = poskoId;
    router.get(
        PresensiGeofencingController.tampilkanQr.url({
            query: { posko_id: poskoId },
        }),
        {},
        { preserveState: true },
    );
    void buatQrBaru();
}

watch(tipeAktif, () => {
    void buatQrBaru();
});

onMounted(() => {
    void buatQrBaru();
    intervalHitungMundur = setInterval(() => {
        if (sisaDetik.value > 0) {
            sisaDetik.value -= 1;
        }
    }, 1000);
    intervalSegarkan = setInterval(() => {
        void buatQrBaru();
    }, 25000);
});

onBeforeUnmount(() => {
    if (intervalHitungMundur) clearInterval(intervalHitungMundur);
    if (intervalSegarkan) clearInterval(intervalSegarkan);
});
</script>

<template>
    <Head title="Kiosk QR Dinamis Posko" />

    <div class="mx-auto max-w-2xl space-y-4">
        <div class="text-center">
            <h1 class="text-2xl font-bold">Kiosk QR Presensi Dinamis</h1>
            <p class="text-sm text-muted-foreground">
                QR berganti otomatis setiap 25 detik (masa berlaku token
                {{ masaBerlakuDetik }} detik) untuk mencegah titip absen.
            </p>
        </div>

        <v-card variant="outlined" class="pa-6 text-center">
            <div class="mb-4 flex flex-wrap justify-center gap-3">
                <v-select
                    :model-value="poskoTerpilihId"
                    :items="daftarPosko"
                    item-title="nama_posko"
                    item-value="id"
                    label="Pilih Posko"
                    hide-details
                    style="max-width: 260px"
                    @update:model-value="gantiPosko"
                />
                <v-btn-toggle
                    v-model="tipeAktif"
                    mandatory
                    color="primary"
                    divided
                >
                    <v-btn value="masuk">QR Masuk</v-btn>
                    <v-btn value="pulang">QR Pulang</v-btn>
                </v-btn-toggle>
            </div>

            <v-alert v-if="galat" type="error" variant="tonal" class="mb-4">
                {{ galat }}
            </v-alert>

            <div class="my-4 flex justify-center">
                <div class="rounded-xl border bg-white p-4 shadow-sm">
                    <canvas ref="canvasQr" />
                </div>
            </div>

            <div class="mb-2 flex items-center justify-center gap-2">
                <v-chip
                    :color="sisaDetik <= 5 ? 'error' : 'primary'"
                    prepend-icon="mdi-timer-sand"
                >
                    Kedaluwarsa dalam {{ sisaDetik }} detik
                </v-chip>
                <v-btn
                    size="small"
                    variant="tonal"
                    prepend-icon="mdi-refresh"
                    :loading="memuat"
                    @click="buatQrBaru"
                >
                    Putar Ulang Sekarang
                </v-btn>
            </div>

            <v-progress-linear
                :model-value="(sisaDetik / masaBerlakuDetik) * 100"
                :color="sisaDetik <= 5 ? 'error' : 'primary'"
                height="8"
                rounded
                class="my-3"
            />

            <div
                v-if="tokenSaatIni"
                class="rounded-lg bg-muted p-2 font-mono text-xs break-all"
            >
                Token: {{ tokenSaatIni }}
            </div>
        </v-card>
    </div>
</template>
