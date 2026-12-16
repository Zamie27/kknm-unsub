<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import KelolaDivisiController from '@/actions/App/Http/Controllers/KelolaDivisiController';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Divisi Posko',
                href: KelolaDivisiController.tampilkan(),
            },
        ],
    },
});

type PoskoOpsi = { id: number; nama_posko: string };
type DivisiItem = {
    id: number;
    posko_id: number;
    name: string;
    description: string | null;
    users_count: number;
    program_kerjas_count: number;
    posko?: PoskoOpsi | null;
};

const props = defineProps<{
    daftarDivisi: DivisiItem[];
    daftarPosko: PoskoOpsi[];
    filterPoskoId: number | null;
}>();

const dialogTerbuka = ref(false);
const modeEditId = ref<number | null>(null);

const form = useForm({
    posko_id: props.filterPoskoId ?? props.daftarPosko[0]?.id ?? null,
    name: '',
    description: '',
});

function gantiFilterPosko(poskoId: number | null): void {
    router.get(
        KelolaDivisiController.tampilkan.url({
            query: poskoId ? { posko_id: poskoId } : {},
        }),
        {},
        { preserveState: true },
    );
}

function bukaTambah(): void {
    modeEditId.value = null;
    form.reset();
    form.posko_id = props.filterPoskoId ?? props.daftarPosko[0]?.id ?? null;
    dialogTerbuka.value = true;
}

function bukaEdit(divisi: DivisiItem): void {
    modeEditId.value = divisi.id;
    form.posko_id = divisi.posko_id;
    form.name = divisi.name;
    form.description = divisi.description ?? '';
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
        form.put(KelolaDivisiController.perbarui.url(modeEditId.value), opsi);
    } else {
        form.post(KelolaDivisiController.simpan.url(), opsi);
    }
}

function hapusDivisi(divisi: DivisiItem): void {
    if (!confirm(`Hapus divisi "${divisi.name}"?`)) return;
    router.delete(KelolaDivisiController.hapus.url(divisi.id), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Kelola Divisi Posko" />

    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold">Manajemen Divisi Posko</h1>
                <p class="text-sm text-muted-foreground">
                    Kelola struktur divisi pelaksana program kerja di tiap
                    posko.
                </p>
            </div>
            <div class="flex items-center gap-3">
                <v-select
                    :model-value="filterPoskoId"
                    :items="daftarPosko"
                    item-title="nama_posko"
                    item-value="id"
                    label="Filter Posko"
                    clearable
                    hide-details
                    style="min-width: 220px"
                    @update:model-value="gantiFilterPosko"
                />
                <v-btn
                    color="primary"
                    prepend-icon="mdi-plus"
                    @click="bukaTambah"
                >
                    Tambah Divisi
                </v-btn>
            </div>
        </div>

        <v-card variant="outlined">
            <v-table>
                <thead>
                    <tr>
                        <th>Nama Divisi</th>
                        <th>Posko</th>
                        <th>Deskripsi</th>
                        <th>Anggota</th>
                        <th>Proker</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="divisi in daftarDivisi" :key="divisi.id">
                        <td class="font-weight-medium">{{ divisi.name }}</td>
                        <td>{{ divisi.posko?.nama_posko ?? '-' }}</td>
                        <td>{{ divisi.description ?? '-' }}</td>
                        <td>{{ divisi.users_count }}</td>
                        <td>{{ divisi.program_kerjas_count }}</td>
                        <td class="text-right">
                            <v-btn
                                icon="mdi-pencil"
                                size="small"
                                variant="text"
                                @click="bukaEdit(divisi)"
                            />
                            <v-btn
                                icon="mdi-delete"
                                size="small"
                                variant="text"
                                color="error"
                                @click="hapusDivisi(divisi)"
                            />
                        </td>
                    </tr>
                    <tr v-if="daftarDivisi.length === 0">
                        <td
                            colspan="6"
                            class="text-medium-emphasis text-center"
                        >
                            Belum ada divisi pada filter ini.
                        </td>
                    </tr>
                </tbody>
            </v-table>
        </v-card>

        <v-dialog v-model="dialogTerbuka" max-width="520">
            <v-card>
                <v-card-title>
                    {{ modeEditId ? 'Edit Divisi' : 'Tambah Divisi Baru' }}
                </v-card-title>
                <v-card-text>
                    <v-select
                        v-model="form.posko_id"
                        :items="daftarPosko"
                        item-title="nama_posko"
                        item-value="id"
                        label="Posko"
                        :error-messages="form.errors.posko_id"
                    />
                    <v-text-field
                        v-model="form.name"
                        label="Nama Divisi"
                        :error-messages="form.errors.name"
                        class="mt-3"
                    />
                    <v-textarea
                        v-model="form.description"
                        label="Deskripsi Tugas Divisi"
                        rows="3"
                        :error-messages="form.errors.description"
                        class="mt-3"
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
                        @click="simpanForm"
                    >
                        Simpan
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>
    </div>
</template>
