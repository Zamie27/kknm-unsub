<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import KelolaKeuanganPoskoController from '@/actions/App/Http/Controllers/KelolaKeuanganPoskoController';
import { formatRupiah, formatTanggal } from '@/lib/format';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Keuangan Posko',
                href: KelolaKeuanganPoskoController.tampilkan(),
            },
        ],
    },
});

type PoskoOpsi = { id: number; nama_posko: string };
type TransaksiItem = {
    id: number;
    posko_id: number;
    type: 'income' | 'expense';
    amount: number;
    category: string;
    description: string | null;
    transaction_date: string;
    receipt_object_key: string | null;
    pembuat?: { id: number; name: string } | null;
};

const props = defineProps<{
    daftarPosko: PoskoOpsi[];
    poskoAktifId: number | null;
    daftarTransaksi: TransaksiItem[];
    ringkasanKas: {
        totalPemasukan: number;
        totalPengeluaran: number;
        saldoAkhir: number;
    };
}>();

const page = usePage();
const adalahAdmin = computed(() => page.props.auth.peran === 'admin');
const dialogTerbuka = ref(false);
const modeEditId = ref<number | null>(null);

const form = useForm({
    posko_id: props.poskoAktifId ?? props.daftarPosko[0]?.id ?? null,
    type: 'income' as 'income' | 'expense',
    amount: 0,
    category: '',
    description: '',
    transaction_date: new Date().toISOString().slice(0, 10),
    receipt: null as File | null,
});

function gantiPosko(poskoId: number): void {
    router.get(
        KelolaKeuanganPoskoController.tampilkan.url({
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
    form.transaction_date = new Date().toISOString().slice(0, 10);
    dialogTerbuka.value = true;
}

function bukaEdit(item: TransaksiItem): void {
    modeEditId.value = item.id;
    form.posko_id = item.posko_id;
    form.type = item.type;
    form.amount = item.amount;
    form.category = item.category;
    form.description = item.description ?? '';
    form.transaction_date = item.transaction_date.slice(0, 10);
    form.receipt = null;
    dialogTerbuka.value = true;
}

function pilihBerkas(files: File | File[] | null): void {
    form.receipt = Array.isArray(files) ? (files[0] ?? null) : files;
}

function simpanForm(): void {
    const opsi = {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            dialogTerbuka.value = false;
        },
    };
    if (modeEditId.value) {
        form.post(
            KelolaKeuanganPoskoController.perbarui.url(modeEditId.value),
            opsi,
        );
    } else {
        form.post(KelolaKeuanganPoskoController.simpan.url(), opsi);
    }
}

function hapusTransaksi(item: TransaksiItem): void {
    if (
        !confirm(
            `Hapus transaksi "${item.category}" (${formatRupiah(item.amount)})?`,
        )
    )
        return;
    router.delete(KelolaKeuanganPoskoController.hapus.url(item.id), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Keuangan & Kas Posko" />

    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold">Keuangan &amp; Kas Posko</h1>
                <p class="text-sm text-muted-foreground">
                    Pencatatan pemasukan, pengeluaran, lampiran nota MinIO, dan
                    ekspor laporan kas PDF.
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
                    style="min-width: 200px"
                    @update:model-value="gantiPosko"
                />
                <v-btn
                    v-if="poskoAktifId"
                    variant="tonal"
                    prepend-icon="mdi-file-pdf-box"
                    :href="
                        KelolaKeuanganPoskoController.eksporPdf.url({
                            query: { posko_id: poskoAktifId },
                        })
                    "
                    target="_blank"
                >
                    Laporan PDF
                </v-btn>
                <v-btn
                    v-if="adalahAdmin"
                    color="primary"
                    prepend-icon="mdi-plus"
                    @click="bukaTambah"
                >
                    Catat Transaksi
                </v-btn>
            </div>
        </div>

        <v-row>
            <v-col cols="12" sm="4">
                <v-card variant="outlined" class="pa-4">
                    <div class="text-caption text-medium-emphasis">
                        Total Pemasukan
                    </div>
                    <div class="text-h6 font-weight-bold text-success mt-1">
                        {{ formatRupiah(ringkasanKas.totalPemasukan) }}
                    </div>
                </v-card>
            </v-col>
            <v-col cols="12" sm="4">
                <v-card variant="outlined" class="pa-4">
                    <div class="text-caption text-medium-emphasis">
                        Total Pengeluaran
                    </div>
                    <div class="text-h6 font-weight-bold text-error mt-1">
                        {{ formatRupiah(ringkasanKas.totalPengeluaran) }}
                    </div>
                </v-card>
            </v-col>
            <v-col cols="12" sm="4">
                <v-card variant="outlined" class="pa-4">
                    <div class="text-caption text-medium-emphasis">
                        Saldo Akhir
                    </div>
                    <div class="text-h6 font-weight-bold mt-1 text-primary">
                        {{ formatRupiah(ringkasanKas.saldoAkhir) }}
                    </div>
                </v-card>
            </v-col>
        </v-row>

        <v-card variant="outlined">
            <v-table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Jenis</th>
                        <th>Kategori &amp; Keterangan</th>
                        <th class="text-right">Nominal</th>
                        <th>Nota</th>
                        <th>Pencatat</th>
                        <th v-if="adalahAdmin" class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="item in daftarTransaksi" :key="item.id">
                        <td>{{ formatTanggal(item.transaction_date) }}</td>
                        <td>
                            <v-chip
                                size="small"
                                :color="
                                    item.type === 'income' ? 'success' : 'error'
                                "
                            >
                                {{
                                    item.type === 'income'
                                        ? 'Pemasukan'
                                        : 'Pengeluaran'
                                }}
                            </v-chip>
                        </td>
                        <td>
                            <div class="font-weight-medium">
                                {{ item.category }}
                            </div>
                            <div class="text-caption text-medium-emphasis">
                                {{ item.description ?? '-' }}
                            </div>
                        </td>
                        <td class="font-weight-medium text-right">
                            {{ formatRupiah(item.amount) }}
                        </td>
                        <td>
                            <v-btn
                                v-if="item.receipt_object_key"
                                size="x-small"
                                variant="tonal"
                                prepend-icon="mdi-download"
                                :href="
                                    KelolaKeuanganPoskoController.unduhNota.url(
                                        item.id,
                                    )
                                "
                                target="_blank"
                            >
                                Nota
                            </v-btn>
                            <span v-else class="text-caption">-</span>
                        </td>
                        <td class="text-caption">
                            {{ item.pembuat?.name ?? '-' }}
                        </td>
                        <td v-if="adalahAdmin" class="text-right">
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
                                @click="hapusTransaksi(item)"
                            />
                        </td>
                    </tr>
                    <tr v-if="daftarTransaksi.length === 0">
                        <td
                            :colspan="adalahAdmin ? 7 : 6"
                            class="text-medium-emphasis text-center"
                        >
                            Belum ada transaksi kas posko.
                        </td>
                    </tr>
                </tbody>
            </v-table>
        </v-card>

        <v-dialog v-model="dialogTerbuka" max-width="560">
            <v-card>
                <v-card-title>
                    {{
                        modeEditId
                            ? 'Edit Transaksi Kas'
                            : 'Catat Transaksi Kas Baru'
                    }}
                </v-card-title>
                <v-card-text>
                    <v-row dense>
                        <v-col cols="12" sm="6">
                            <v-select
                                v-model="form.type"
                                :items="[
                                    { title: 'Pemasukan', value: 'income' },
                                    { title: 'Pengeluaran', value: 'expense' },
                                ]"
                                label="Jenis Transaksi"
                                :error-messages="form.errors.type"
                            />
                        </v-col>
                        <v-col cols="12" sm="6">
                            <v-text-field
                                v-model="form.transaction_date"
                                label="Tanggal"
                                type="date"
                                :error-messages="form.errors.transaction_date"
                            />
                        </v-col>
                        <v-col cols="12" sm="6">
                            <v-text-field
                                v-model.number="form.amount"
                                label="Nominal (Rp)"
                                type="number"
                                :error-messages="form.errors.amount"
                            />
                        </v-col>
                        <v-col cols="12" sm="6">
                            <v-text-field
                                v-model="form.category"
                                label="Kategori"
                                placeholder="Konsumsi, ATK, Iuran, dll."
                                :error-messages="form.errors.category"
                            />
                        </v-col>
                        <v-col cols="12">
                            <v-textarea
                                v-model="form.description"
                                label="Keterangan"
                                rows="2"
                                :error-messages="form.errors.description"
                            />
                        </v-col>
                        <v-col cols="12">
                            <v-file-input
                                label="Lampiran Nota (JPG/PNG/PDF, maks 5MB)"
                                accept=".jpg,.jpeg,.png,.pdf"
                                prepend-icon="mdi-paperclip"
                                :error-messages="form.errors.receipt"
                                @update:model-value="pilihBerkas"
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
