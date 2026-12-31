<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import QRCode from 'qrcode';
import { computed, nextTick, onMounted, ref, watch } from 'vue';
import PresensiGeofencingController from '@/actions/App/Http/Controllers/PresensiGeofencingController';
import { formatTanggalJam } from '@/lib/format';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'QR Presensi Posko',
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
};

type QrAktif = {
    token: string;
    url: string;
    diterbitkan_at: string | null;
    penerbit: string | null;
    berita_acara: string | null;
} | null;

const props = defineProps<{
    daftarPosko: PoskoOpsi[];
    poskoAktifId: number | null;
    qrAktif: QrAktif;
    jadwalPresensi: { masuk: string; pulang: string } | null;
}>();

const canvasQr = ref<HTMLCanvasElement | null>(null);
const dialogTerbuka = ref(false);

const poskoAktif = computed(
    () => props.daftarPosko.find((p) => p.id === props.poskoAktifId) ?? null,
);

const form = useForm({
    posko_id: props.poskoAktifId ?? 0,
    berita_acara: '',
});

async function gambarQr(): Promise<void> {
    await nextTick();
    if (!canvasQr.value || !props.qrAktif) return;
    await QRCode.toCanvas(canvasQr.value, props.qrAktif.url, {
        width: 320,
        margin: 2,
    });
}

function gantiPosko(poskoId: number): void {
    router.get(
        PresensiGeofencingController.tampilkanQr.url({
            query: { posko_id: poskoId },
        }),
        {},
        { preserveState: true },
    );
}

function cetakQr(): void {
    window.print();
}

function bukaDialog(): void {
    form.posko_id = props.poskoAktifId ?? 0;
    form.berita_acara = '';
    form.clearErrors();
    dialogTerbuka.value = true;
}

function terbitkan(): void {
    form.post(PresensiGeofencingController.terbitkanQr.url(), {
        preserveScroll: true,
        onSuccess: () => {
            dialogTerbuka.value = false;
            form.reset('berita_acara');
        },
    });
}

watch(
    () => props.qrAktif,
    () => void gambarQr(),
    { deep: true },
);
onMounted(() => void gambarQr());
</script>
<template>
    <Head title="QR Presensi Posko" />

    <div class="space-y-4">
        <div
            class="flex flex-wrap items-center justify-between gap-3 print:hidden"
        >
            <div>
                <h1 class="text-2xl font-bold">QR Presensi Posko</h1>
                <p class="text-sm text-muted-foreground">
                    Satu QR per posko — cetak dan tempel di posko. QR berlaku
                    sampai diterbitkan QR baru beserta berita acara.
                </p>
            </div>
            <v-select
                v-if="daftarPosko.length > 1"
                :model-value="poskoAktifId"
                :items="daftarPosko"
                item-title="nama_posko"
                item-value="id"
                label="Pilih Posko"
                hide-details
                style="max-width: 280px"
                @update:model-value="gantiPosko"
            />
        </div>

        <v-alert
            v-if="!poskoAktif"
            type="warning"
            variant="tonal"
            class="print:hidden"
        >
            Anda belum terhubung ke posko mana pun. Hubungi Administrator
            Sistem.
        </v-alert>

        <template v-else>
            <v-alert
                v-if="!qrAktif"
                type="warning"
                variant="tonal"
                class="print:hidden"
            >
                Posko ini belum memiliki QR presensi. Terbitkan QR pertama
                beserta berita acara.
            </v-alert>

            <v-card variant="outlined" class="pa-6 text-center">
                <div class="text-subtitle-1 font-weight-bold">
                    {{ poskoAktif.nama_posko }}
                </div>
                <div class="text-caption text-medium-emphasis">
                    Desa {{ poskoAktif.desa }} • Radius sah &le;
                    {{ poskoAktif.radius_meter }}m
                    <template v-if="jadwalPresensi">
                        • Absen masuk {{ jadwalPresensi.masuk }} • Absen pulang
                        {{ jadwalPresensi.pulang }}
                    </template>
                </div>
                <template v-if="qrAktif">
                    <div class="my-4 flex justify-center">
                        <div class="rounded-xl border bg-white p-4 shadow-sm">
                            <canvas ref="canvasQr" />
                        </div>
                    </div>

                    <div class="text-sm">
                        Pindai QR ini dari halaman
                        <strong>Presensi Geofencing</strong> di HP Anda.
                    </div>
                    <div
                        class="mx-auto mt-2 max-w-xl rounded-lg bg-muted p-2 font-mono text-xs break-all"
                    >
                        {{ qrAktif.url }}
                    </div>
                    <div
                        class="text-caption text-medium-emphasis mt-2 print:hidden"
                    >
                        Diterbitkan
                        {{ formatTanggalJam(qrAktif.diterbitkan_at) }}
                        <template v-if="qrAktif.penerbit">
                            oleh {{ qrAktif.penerbit }}
                        </template>
                    </div>
                    <div
                        v-if="qrAktif.berita_acara"
                        class="text-caption mt-1 print:hidden"
                    >
                        Berita acara: {{ qrAktif.berita_acara }}
                    </div>

                    <div
                        class="mt-4 flex flex-wrap justify-center gap-2 print:hidden"
                    >
                        <v-btn
                            variant="tonal"
                            color="primary"
                            prepend-icon="mdi-printer"
                            @click="cetakQr"
                        >
                            Cetak QR
                        </v-btn>
                        <v-btn
                            variant="tonal"
                            color="warning"
                            prepend-icon="mdi-qrcode-edit"
                            @click="bukaDialog"
                        >
                            Terbitkan QR Baru
                        </v-btn>
                    </div>
                </template>

                <div v-else class="mt-4 print:hidden">
                    <v-btn
                        color="primary"
                        prepend-icon="mdi-qrcode-plus"
                        @click="bukaDialog"
                    >
                        Terbitkan QR Pertama
                    </v-btn>
                </div>
            </v-card>
        </template>
        <v-dialog v-model="dialogTerbuka" max-width="520">
            <v-card>
                <v-card-title>Terbitkan QR Presensi Baru</v-card-title>
                <v-card-text>
                    <v-alert
                        type="warning"
                        variant="tonal"
                        density="compact"
                        class="mb-3"
                    >
                        QR lama langsung tidak berlaku. Cetak dan tempel QR baru
                        di posko, lalu catat alasan penerbitan pada berita
                        acara.
                    </v-alert>
                    <v-textarea
                        v-model="form.berita_acara"
                        label="Berita acara penerbitan QR"
                        placeholder="Contoh: QR lama rusak terkena air, diterbitkan QR pengganti."
                        rows="3"
                        :error-messages="form.errors.berita_acara"
                    />
                </v-card-text>
                <v-card-actions>
                    <v-spacer />
                    <v-btn variant="text" @click="dialogTerbuka = false">
                        Batal
                    </v-btn>
                    <v-btn
                        color="primary"
                        :loading="form.processing"
                        :disabled="form.berita_acara.trim().length < 10"
                        @click="terbitkan"
                    >
                        Terbitkan QR Baru
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>
    </div>
</template>
