<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import KelolaProgramKerjaController from '@/actions/App/Http/Controllers/KelolaProgramKerjaController';
import { formatTanggal } from '@/lib/format';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Program Kerja',
                href: KelolaProgramKerjaController.tampilkan(),
            },
        ],
    },
});

type PoskoOpsi = { id: number; nama_posko: string };
type DivisiOpsi = { id: number; name: string };
type ProkerItem = {
    id: number;
    posko_id: number;
    division_id: number | null;
    title: string;
    description: string | null;
    target_output: string | null;
    start_date: string | null;
    end_date: string | null;
    progress_percent: number;
    status: 'planned' | 'in_progress' | 'completed';
    documents_count: number;
    division?: DivisiOpsi | null;
};

const props = defineProps<{
    daftarPosko: PoskoOpsi[];
    poskoAktifId: number | null;
    daftarDivisi: DivisiOpsi[];
    daftarProker: ProkerItem[];
}>();

const page = usePage();
const adalahAdmin = computed(() => page.props.auth.peran === 'admin');
const dialogTerbuka = ref(false);
const modeEditId = ref<number | null>(null);

const form = useForm({
    posko_id: props.poskoAktifId ?? props.daftarPosko[0]?.id ?? null,
    division_id: null as number | null,
    title: '',
    description: '',
    target_output: '',
    start_date: '',
    end_date: '',
    progress_percent: 0,
    status: 'planned' as 'planned' | 'in_progress' | 'completed',
});

function gantiPosko(poskoId: number): void {
    router.get(
        KelolaProgramKerjaController.tampilkan.url({
            query: { posko_id: poskoId },
        }),
        {},
        { preserveState: true },
    );
}

function bukaTambah(): void {
    modeEditId.value = null;
    form.reset();
    form.posko_id = props.poskoAktifId ?? props.daftarPosko[0]?.id ?? null;
    dialogTerbuka.value = true;
}

function bukaEdit(item: ProkerItem): void {
    modeEditId.value = item.id;
    form.posko_id = item.posko_id;
    form.division_id = item.division_id;
    form.title = item.title;
    form.description = item.description ?? '';
    form.target_output = item.target_output ?? '';
    form.start_date = item.start_date ? item.start_date.slice(0, 10) : '';
    form.end_date = item.end_date ? item.end_date.slice(0, 10) : '';
    form.progress_percent = item.progress_percent;
    form.status = item.status;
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
            KelolaProgramKerjaController.perbarui.url(modeEditId.value),
            opsi,
        );
    } else {
        form.post(KelolaProgramKerjaController.simpan.url(), opsi);
    }
}

function hapusProker(item: ProkerItem): void {
    if (!confirm(`Hapus program kerja "${item.title}"?`)) return;
    router.delete(KelolaProgramKerjaController.hapus.url(item.id), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Program Kerja KKNM" />

    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold">Program Kerja Posko</h1>
                <p class="text-sm text-muted-foreground">
                    Kelola rencana kerja, target luaran, jadwal pelaksanaan, dan
                    persentase capaian.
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
                    v-if="adalahAdmin"
                    color="primary"
                    prepend-icon="mdi-plus"
                    @click="bukaTambah"
                >
                    Tambah Proker
                </v-btn>
            </div>
        </div>

        <v-row>
            <v-col v-for="item in daftarProker" :key="item.id" cols="12" md="6">
                <v-card variant="outlined" class="pa-4">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="text-subtitle-1 font-weight-bold">
                                {{ item.title }}
                            </div>
                            <div class="text-caption text-medium-emphasis">
                                Divisi: {{ item.division?.name ?? 'Umum' }} •
                                {{ formatTanggal(item.start_date) }} s/d
                                {{ formatTanggal(item.end_date) }}
                            </div>
                        </div>
                        <v-chip
                            size="small"
                            :color="
                                item.status === 'completed'
                                    ? 'success'
                                    : item.status === 'in_progress'
                                      ? 'primary'
                                      : 'default'
                            "
                        >
                            {{
                                item.status === 'completed'
                                    ? 'Selesai'
                                    : item.status === 'in_progress'
                                      ? 'Berjalan'
                                      : 'Direncanakan'
                            }}
                        </v-chip>
                    </div>

                    <p
                        v-if="item.description"
                        class="text-body-2 text-medium-emphasis mt-2"
                    >
                        {{ item.description }}
                    </p>
                    <div v-if="item.target_output" class="text-caption mt-2">
                        <strong>Target Luaran:</strong> {{ item.target_output }}
                    </div>

                    <div class="mt-3">
                        <div class="text-caption mb-1 flex justify-between">
                            <span>Progres Pelaksanaan</span>
                            <strong>{{ item.progress_percent }}%</strong>
                        </div>
                        <v-progress-linear
                            :model-value="item.progress_percent"
                            color="primary"
                            height="8"
                            rounded
                        />
                    </div>

                    <div
                        class="text-caption mt-3 flex items-center justify-between"
                    >
                        <span>Dokumen terkait: {{ item.documents_count }}</span>
                        <div v-if="adalahAdmin">
                            <v-btn
                                size="small"
                                variant="text"
                                icon="mdi-pencil"
                                @click="bukaEdit(item)"
                            />
                            <v-btn
                                size="small"
                                variant="text"
                                icon="mdi-delete"
                                color="error"
                                @click="hapusProker(item)"
                            />
                        </div>
                    </div>
                </v-card>
            </v-col>
        </v-row>

        <v-alert v-if="daftarProker.length === 0" type="info" variant="tonal">
            Belum ada program kerja pada posko ini.
        </v-alert>

        <v-dialog v-model="dialogTerbuka" max-width="600">
            <v-card>
                <v-card-title>
                    {{
                        modeEditId
                            ? 'Edit Program Kerja'
                            : 'Tambah Program Kerja Baru'
                    }}
                </v-card-title>
                <v-card-text>
                    <v-row dense>
                        <v-col cols="12" sm="6">
                            <v-text-field
                                v-model="form.title"
                                label="Judul Program Kerja"
                                :error-messages="form.errors.title"
                            />
                        </v-col>
                        <v-col cols="12" sm="6">
                            <v-select
                                v-model="form.division_id"
                                :items="daftarDivisi"
                                item-title="name"
                                item-value="id"
                                label="Divisi Penanggung Jawab"
                                clearable
                            />
                        </v-col>
                        <v-col cols="12">
                            <v-textarea
                                v-model="form.description"
                                label="Deskripsi Kegiatan"
                                rows="2"
                            />
                        </v-col>
                        <v-col cols="12">
                            <v-text-field
                                v-model="form.target_output"
                                label="Target Luaran"
                            />
                        </v-col>
                        <v-col cols="6">
                            <v-text-field
                                v-model="form.start_date"
                                label="Tanggal Mulai"
                                type="date"
                            />
                        </v-col>
                        <v-col cols="6">
                            <v-text-field
                                v-model="form.end_date"
                                label="Tanggal Selesai"
                                type="date"
                                :error-messages="form.errors.end_date"
                            />
                        </v-col>
                        <v-col cols="12" sm="6">
                            <v-select
                                v-model="form.status"
                                :items="[
                                    { title: 'Direncanakan', value: 'planned' },
                                    { title: 'Berjalan', value: 'in_progress' },
                                    { title: 'Selesai', value: 'completed' },
                                ]"
                                label="Status"
                            />
                        </v-col>
                        <v-col cols="12" sm="6">
                            <div class="text-caption">
                                Progres: {{ form.progress_percent }}%
                            </div>
                            <v-slider
                                v-model="form.progress_percent"
                                :min="0"
                                :max="100"
                                :step="5"
                                color="primary"
                                hide-details
                            />
                        </v-col>
                    </v-row>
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
