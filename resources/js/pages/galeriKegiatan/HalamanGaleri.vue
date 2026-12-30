<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import GaleriKegiatanController from '@/actions/App/Http/Controllers/GaleriKegiatanController';
import { formatTanggalJam } from '@/lib/format';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Galeri Kegiatan',
                href: GaleriKegiatanController.tampilkan(),
            },
        ],
    },
});

type PoskoOpsi = { id: number; nama_posko: string };
type MediaItem = {
    id: string;
    originalFileName: string;
    type: string;
    fileCreatedAt: string | null;
};

const props = defineProps<{
    daftarPosko: PoskoOpsi[];
    poskoAktifId: number | null;
    namaAlbum: string | null;
    galeri?: {
        media: MediaItem[];
        galat: string | null;
    };
}>();

const daftarMedia = computed(() => props.galeri?.media ?? []);
const galatImmich = computed(() => props.galeri?.galat ?? null);
const sedangMemuat = computed(() => props.galeri === undefined);

const page = usePage();
const peran = computed(() => page.props.auth.peran);
const bisaUnggah = computed(() => peran.value !== 'dpl');
const dialogUnggah = ref(false);
const mediaPratinjau = ref<MediaItem | null>(null);

const form = useForm({
    posko_id: props.poskoAktifId ?? props.daftarPosko[0]?.id ?? null,
    berkas: null as File | null,
});

function gantiPosko(poskoId: number): void {
    router.get(
        GaleriKegiatanController.tampilkan.url({
            query: { posko_id: poskoId },
        }),
        {},
        { preserveState: true },
    );
}

function pilihBerkas(files: File | File[] | null): void {
    form.berkas = Array.isArray(files) ? (files[0] ?? null) : files;
}

function kirimMedia(): void {
    form.posko_id = props.poskoAktifId ?? props.daftarPosko[0]?.id ?? null;
    form.post(GaleriKegiatanController.unggah.url(), {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            dialogUnggah.value = false;
            form.reset('berkas');
        },
    });
}

function hapusMedia(item: MediaItem): void {
    if (!confirm(`Hapus media "${item.originalFileName}" dari server Immich?`))
        return;
    router.delete(
        GaleriKegiatanController.hapus.url(item.id, {
            query: props.poskoAktifId ? { posko_id: props.poskoAktifId } : {},
        }),
        {
            preserveScroll: true,
            onSuccess: () => {
                mediaPratinjau.value = null;
            },
        },
    );
}
</script>

<template>
    <Head title="Galeri Kegiatan Immich" />

    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold">
                    Galeri Dokumentasi Kegiatan (Immich)
                </h1>
                <p class="text-sm text-muted-foreground">
                    Album: <strong>{{ namaAlbum ?? '-' }}</strong> • Mendukung
                    JPG, PNG, dan MP4 hingga 50MB.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <v-select
                    v-if="daftarPosko.length > 1"
                    :model-value="poskoAktifId"
                    :items="daftarPosko"
                    item-title="nama_posko"
                    item-value="id"
                    label="Posko"
                    hide-details
                    style="min-width: 200px"
                    @update:model-value="gantiPosko"
                />
                <v-btn
                    v-if="bisaUnggah && poskoAktifId"
                    color="primary"
                    prepend-icon="mdi-image-plus"
                    @click="dialogUnggah = true"
                >
                    Unggah Foto/Video
                </v-btn>
            </div>
        </div>

        <v-progress-linear
            v-if="sedangMemuat"
            indeterminate
            color="primary"
            height="4"
            rounded
        />

        <v-alert v-else-if="galatImmich" type="warning" variant="tonal">
            {{ galatImmich }}
        </v-alert>

        <v-alert
            v-else-if="daftarMedia.length === 0"
            type="info"
            variant="tonal"
        >
            Belum ada foto atau video dokumentasi pada album ini.
        </v-alert>

        <div
            v-else
            class="grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4"
        >
            <v-card
                v-for="item in daftarMedia"
                :key="item.id"
                variant="outlined"
                class="cursor-pointer overflow-hidden"
                @click="mediaPratinjau = item"
            >
                <div class="relative aspect-square bg-muted">
                    <img
                        :src="GaleriKegiatanController.thumbnail.url(item.id)"
                        :alt="item.originalFileName"
                        class="h-full w-full object-cover"
                        loading="lazy"
                    />
                    <v-chip
                        v-if="item.type === 'VIDEO'"
                        size="x-small"
                        color="black"
                        class="position-absolute ma-2 top-0 right-0"
                    >
                        VIDEO
                    </v-chip>
                </div>
                <v-card-text class="pa-2">
                    <div class="text-caption font-weight-medium truncate">
                        {{ item.originalFileName }}
                    </div>
                    <div class="text-caption text-medium-emphasis">
                        {{ formatTanggalJam(item.fileCreatedAt) }}
                    </div>
                </v-card-text>
            </v-card>
        </div>

        <v-dialog v-model="dialogUnggah" max-width="480">
            <v-card>
                <v-card-title>Unggah Dokumentasi ke Immich</v-card-title>
                <v-card-text>
                    <v-file-input
                        label="Pilih Foto/Video (JPG, PNG, MP4 — maks 50MB)"
                        accept=".jpg,.jpeg,.png,.mp4"
                        prepend-icon="mdi-camera"
                        :error-messages="form.errors.berkas"
                        @update:model-value="pilihBerkas"
                    />
                </v-card-text>
                <v-card-actions>
                    <v-spacer />
                    <v-btn variant="text" @click="dialogUnggah = false">
                        Batal
                    </v-btn>
                    <v-btn
                        color="primary"
                        :loading="form.processing"
                        :disabled="!form.berkas"
                        @click="kirimMedia"
                    >
                        Unggah
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>

        <v-dialog
            :model-value="mediaPratinjau !== null"
            max-width="860"
            @update:model-value="(v) => !v && (mediaPratinjau = null)"
        >
            <v-card v-if="mediaPratinjau">
                <v-card-title class="d-flex align-center justify-space-between">
                    <span class="truncate">{{
                        mediaPratinjau.originalFileName
                    }}</span>
                    <v-btn
                        icon="mdi-close"
                        variant="text"
                        @click="mediaPratinjau = null"
                    />
                </v-card-title>
                <v-card-text class="text-center">
                    <video
                        v-if="mediaPratinjau.type === 'VIDEO'"
                        :src="
                            GaleriKegiatanController.asli.url(mediaPratinjau.id)
                        "
                        controls
                        class="mx-auto max-h-[65vh] rounded-lg"
                    />
                    <img
                        v-else
                        :src="
                            GaleriKegiatanController.asli.url(mediaPratinjau.id)
                        "
                        :alt="mediaPratinjau.originalFileName"
                        class="mx-auto max-h-[65vh] rounded-lg object-contain"
                    />
                </v-card-text>
                <v-card-actions>
                    <v-btn
                        variant="tonal"
                        prepend-icon="mdi-download"
                        :href="
                            GaleriKegiatanController.asli.url(mediaPratinjau.id)
                        "
                        target="_blank"
                    >
                        Unduh Asli
                    </v-btn>
                    <v-spacer />
                    <v-btn
                        v-if="peran === 'admin'"
                        color="error"
                        variant="tonal"
                        prepend-icon="mdi-delete"
                        @click="hapusMedia(mediaPratinjau)"
                    >
                        Hapus
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>
    </div>
</template>
