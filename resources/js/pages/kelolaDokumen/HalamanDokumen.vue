<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import KelolaDokumenController from '@/actions/App/Http/Controllers/KelolaDokumenController';
import { formatTanggalJam } from '@/lib/format';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Arsip Dokumen',
                href: KelolaDokumenController.tampilkan(),
            },
        ],
    },
});

type PoskoOpsi = { id: number; nama_posko: string };
type ProkerOpsi = { id: number; title: string };
type DokumenItem = {
    id: number;
    program_kerja_id: number;
    title: string;
    file_name: string;
    mime_type: string;
    file_size: number;
    uploaded_by: number;
    created_at: string;
    program_kerja?: { id: number; title: string } | null;
    pengunggah?: { id: number; name: string } | null;
};

const props = defineProps<{
    daftarPosko: PoskoOpsi[];
    poskoAktifId: number | null;
    daftarProker: ProkerOpsi[];
    filterProkerId: number | null;
    daftarDokumen: DokumenItem[];
}>();

const page = usePage();
const peran = computed(() => page.props.auth.peran);
const userId = computed(() => page.props.auth.user.id);
const bisaUnggah = computed(() => peran.value !== 'dpl');
const dialogTerbuka = ref(false);

const form = useForm({
    program_kerja_id: props.filterProkerId ?? props.daftarProker[0]?.id ?? null,
    title: '',
    berkas: null as File | null,
});

function gantiFilter(poskoId: number | null, prokerId: number | null): void {
    const query: Record<string, number> = {};
    if (poskoId) query.posko_id = poskoId;
    if (prokerId) query.program_kerja_id = prokerId;
    router.get(
        KelolaDokumenController.tampilkan.url({ query }),
        {},
        { preserveState: true },
    );
}

function pilihBerkas(files: File | File[] | null): void {
    form.berkas = Array.isArray(files) ? (files[0] ?? null) : files;
}

function simpanDokumen(): void {
    form.post(KelolaDokumenController.simpan.url(), {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            dialogTerbuka.value = false;
            form.reset('title', 'berkas');
        },
    });
}

function hapusDokumen(item: DokumenItem): void {
    if (!confirm(`Hapus dokumen "${item.title}" dari MinIO?`)) return;
    router.delete(KelolaDokumenController.hapus.url(item.id), {
        preserveScroll: true,
    });
}

function formatUkuran(bytes: number): string {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
}
</script>

<template>
    <Head title="Arsip Dokumen MinIO" />

    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold">
                    Arsip Dokumen Program Kerja (MinIO)
                </h1>
                <p class="text-sm text-muted-foreground">
                    Simpan proposal, LPJ, dan surat menyurat (PDF, DOCX, XLSX,
                    PPTX, maks. 10MB).
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <v-select
                    v-if="daftarPosko.length > 1"
                    :model-value="poskoAktifId"
                    :items="daftarPosko"
                    item-title="nama_posko"
                    item-value="id"
                    label="Posko"
                    hide-details
                    style="min-width: 190px"
                    @update:model-value="(v) => gantiFilter(v, null)"
                />
                <v-select
                    :model-value="filterProkerId"
                    :items="daftarProker"
                    item-title="title"
                    item-value="id"
                    label="Filter Proker"
                    clearable
                    hide-details
                    style="min-width: 210px"
                    @update:model-value="(v) => gantiFilter(poskoAktifId, v)"
                />
                <v-btn
                    v-if="bisaUnggah"
                    color="primary"
                    prepend-icon="mdi-cloud-upload"
                    :disabled="daftarProker.length === 0"
                    @click="dialogTerbuka = true"
                >
                    Unggah Dokumen
                </v-btn>
            </div>
        </div>

        <v-card variant="outlined">
            <v-table>
                <thead>
                    <tr>
                        <th>Judul Dokumen</th>
                        <th>Program Kerja</th>
                        <th>Berkas &amp; Ukuran</th>
                        <th>Pengunggah</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="item in daftarDokumen" :key="item.id">
                        <td class="font-weight-medium">{{ item.title }}</td>
                        <td>{{ item.program_kerja?.title ?? '-' }}</td>
                        <td class="text-caption">
                            {{ item.file_name }}
                            <div class="text-medium-emphasis">
                                {{ formatUkuran(item.file_size) }}
                            </div>
                        </td>
                        <td class="text-caption">
                            {{ item.pengunggah?.name ?? '-' }}
                            <div class="text-medium-emphasis">
                                {{ formatTanggalJam(item.created_at) }}
                            </div>
                        </td>
                        <td class="text-right whitespace-nowrap">
                            <v-btn
                                size="small"
                                variant="tonal"
                                color="primary"
                                prepend-icon="mdi-download"
                                :href="
                                    KelolaDokumenController.unduh.url(item.id)
                                "
                                target="_blank"
                            >
                                Unduh
                            </v-btn>
                            <v-btn
                                v-if="
                                    peran === 'admin' ||
                                    item.uploaded_by === userId
                                "
                                icon="mdi-delete"
                                size="small"
                                variant="text"
                                color="error"
                                class="ml-1"
                                @click="hapusDokumen(item)"
                            />
                        </td>
                    </tr>
                    <tr v-if="daftarDokumen.length === 0">
                        <td
                            colspan="5"
                            class="text-medium-emphasis text-center"
                        >
                            Belum ada dokumen terarsip.
                        </td>
                    </tr>
                </tbody>
            </v-table>
        </v-card>

        <v-dialog v-model="dialogTerbuka" max-width="520">
            <v-card>
                <v-card-title>Unggah Dokumen ke MinIO</v-card-title>
                <v-card-text>
                    <v-select
                        v-model="form.program_kerja_id"
                        :items="daftarProker"
                        item-title="title"
                        item-value="id"
                        label="Program Kerja Terkait"
                        :error-messages="form.errors.program_kerja_id"
                    />
                    <v-text-field
                        v-model="form.title"
                        label="Judul Dokumen"
                        :error-messages="form.errors.title"
                        class="mt-3"
                    />
                    <v-file-input
                        label="Berkas (PDF, DOCX, XLSX, PPTX — maks 10MB)"
                        accept=".pdf,.docx,.xlsx,.pptx"
                        prepend-icon="mdi-file-document"
                        :error-messages="form.errors.berkas"
                        class="mt-3"
                        @update:model-value="pilihBerkas"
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
                        @click="simpanDokumen"
                    >
                        Unggah
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>
    </div>
</template>
