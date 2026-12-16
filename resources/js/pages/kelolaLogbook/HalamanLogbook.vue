<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import KelolaLogbookHarianController from '@/actions/App/Http/Controllers/KelolaLogbookHarianController';
import { formatTanggal } from '@/lib/format';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Logbook Harian',
                href: KelolaLogbookHarianController.tampilkan(),
            },
        ],
    },
});

type LogbookItem = {
    id: number;
    date: string;
    title: string;
    activity_description: string;
    verification_status: 'pending' | 'approved' | 'rejected';
    dpl_note: string | null;
    verifikator?: { id: number; name: string } | null;
};

defineProps<{
    daftarLogbook: LogbookItem[];
}>();

const dialogTerbuka = ref(false);
const modeEditId = ref<number | null>(null);

const form = useForm({
    date: new Date().toISOString().slice(0, 10),
    title: '',
    activity_description: '',
});

function warnaStatus(status: string): string {
    if (status === 'approved') return 'success';
    if (status === 'rejected') return 'error';
    return 'warning';
}

function labelStatus(status: string): string {
    if (status === 'approved') return 'Disetujui';
    if (status === 'rejected') return 'Ditolak';
    return 'Menunggu DPL';
}

function bukaTambah(): void {
    modeEditId.value = null;
    form.reset();
    form.date = new Date().toISOString().slice(0, 10);
    dialogTerbuka.value = true;
}

function bukaEdit(item: LogbookItem): void {
    modeEditId.value = item.id;
    form.date = item.date.slice(0, 10);
    form.title = item.title;
    form.activity_description = item.activity_description;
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
            KelolaLogbookHarianController.perbarui.url(modeEditId.value),
            opsi,
        );
    } else {
        form.post(KelolaLogbookHarianController.simpan.url(), opsi);
    }
}

function hapusLogbook(item: LogbookItem): void {
    if (!confirm(`Hapus logbook "${item.title}"?`)) return;
    router.delete(KelolaLogbookHarianController.hapus.url(item.id), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Logbook Harian KKNM" />

    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold">Logbook Kegiatan Harian</h1>
                <p class="text-sm text-muted-foreground">
                    Catat aktivitas harian KKNM untuk diverifikasi oleh DPL
                    pembina.
                </p>
            </div>
            <div class="flex gap-2">
                <v-btn
                    variant="tonal"
                    prepend-icon="mdi-file-pdf-box"
                    :href="KelolaLogbookHarianController.eksporPdf.url()"
                    target="_blank"
                >
                    Cetak PDF
                </v-btn>
                <v-btn
                    color="primary"
                    prepend-icon="mdi-plus"
                    @click="bukaTambah"
                >
                    Tulis Logbook
                </v-btn>
            </div>
        </div>

        <v-card variant="outlined">
            <v-table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Judul &amp; Uraian Aktivitas</th>
                        <th>Status DPL</th>
                        <th>Catatan DPL</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="item in daftarLogbook" :key="item.id">
                        <td class="whitespace-nowrap">
                            {{ formatTanggal(item.date) }}
                        </td>
                        <td>
                            <div class="font-weight-medium">
                                {{ item.title }}
                            </div>
                            <div
                                class="text-caption text-medium-emphasis mt-1 whitespace-pre-line"
                            >
                                {{ item.activity_description }}
                            </div>
                        </td>
                        <td>
                            <v-chip
                                size="small"
                                :color="warnaStatus(item.verification_status)"
                            >
                                {{ labelStatus(item.verification_status) }}
                            </v-chip>
                        </td>
                        <td class="text-caption">
                            {{ item.dpl_note ?? '-' }}
                            <div
                                v-if="item.verifikator"
                                class="text-medium-emphasis"
                            >
                                — {{ item.verifikator.name }}
                            </div>
                        </td>
                        <td class="text-right whitespace-nowrap">
                            <template
                                v-if="item.verification_status !== 'approved'"
                            >
                                <v-btn
                                    icon="mdi-pencil"
                                    size="small"
                                    variant="text"
                                    @click="bukaEdit(item)"
                                />
                                <v-btn
                                    icon="mdi-delete"
                                    size="small"
                                    variant="text"
                                    color="error"
                                    @click="hapusLogbook(item)"
                                />
                            </template>
                            <v-chip v-else size="x-small" color="success">
                                Terkunci
                            </v-chip>
                        </td>
                    </tr>
                    <tr v-if="daftarLogbook.length === 0">
                        <td
                            colspan="5"
                            class="text-medium-emphasis text-center"
                        >
                            Belum ada logbook harian.
                        </td>
                    </tr>
                </tbody>
            </v-table>
        </v-card>

        <v-dialog v-model="dialogTerbuka" max-width="580">
            <v-card>
                <v-card-title>
                    {{ modeEditId ? 'Edit Logbook Harian' : 'Tambah Logbook' }}
                </v-card-title>
                <v-card-text>
                    <v-text-field
                        v-model="form.date"
                        label="Tanggal Kegiatan"
                        type="date"
                        :error-messages="form.errors.date"
                    />
                    <v-text-field
                        v-model="form.title"
                        label="Judul Kegiatan"
                        :error-messages="form.errors.title"
                        class="mt-3"
                    />
                    <v-textarea
                        v-model="form.activity_description"
                        label="Uraian Aktivitas (minimal 10 karakter)"
                        rows="5"
                        :error-messages="form.errors.activity_description"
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
