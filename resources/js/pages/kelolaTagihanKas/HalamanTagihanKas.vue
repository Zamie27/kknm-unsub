<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import BayarKasIuranController from '@/actions/App/Http/Controllers/BayarKasIuranController';
import KelolaTagihanKasController from '@/actions/App/Http/Controllers/KelolaTagihanKasController';
import { formatRupiah, formatTanggal } from '@/lib/format';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Kelola Tagihan Kas',
                href: KelolaTagihanKasController.tampilkan(),
            },
        ],
    },
});

type PoskoOpsi = { id: number; nama_posko: string };
type PembayaranItem = {
    id: number;
    user_id: number;
    status: 'unpaid' | 'pending' | 'paid';
    proof_object_key: string | null;
    paid_at: string | null;
    user?: { id: number; name: string; npm_or_nidn: string | null } | null;
};

type TagihanItem = {
    id: number;
    posko_id: number;
    title: string;
    amount: number;
    due_date: string;
    description: string | null;
    pembayaran: PembayaranItem[];
};

const props = defineProps<{
    daftarPosko: PoskoOpsi[];
    poskoAktifId: number | null;
    daftarTagihan: TagihanItem[];
}>();

const dialogTerbuka = ref(false);
const form = useForm({
    posko_id: props.poskoAktifId ?? props.daftarPosko[0]?.id ?? null,
    title: '',
    amount: 25000,
    due_date: new Date().toISOString().slice(0, 10),
    description: '',
});

function gantiPosko(poskoId: number): void {
    router.get(
        KelolaTagihanKasController.tampilkan.url({
            query: { posko_id: poskoId },
        }),
        {},
        { preserveState: true },
    );
}

function simpanTagihan(): void {
    form.post(KelolaTagihanKasController.simpan.url(), {
        preserveScroll: true,
        onSuccess: () => {
            dialogTerbuka.value = false;
            form.reset('title', 'description');
        },
    });
}

function verifikasi(pembayaranId: number, status: 'paid' | 'unpaid'): void {
    router.patch(
        KelolaTagihanKasController.verifikasiPembayaran.url(pembayaranId),
        { status },
        { preserveScroll: true },
    );
}

function hapusTagihan(tagihan: TagihanItem): void {
    if (!confirm(`Hapus tagihan "${tagihan.title}"?`)) return;
    router.delete(KelolaTagihanKasController.hapus.url(tagihan.id), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Kelola Tagihan Kas Iuran" />

    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold">Kelola Tagihan Iuran Kas</h1>
                <p class="text-sm text-muted-foreground">
                    Buat tagihan kolektif untuk seluruh anggota posko dan
                    verifikasi bukti pembayaran.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <v-select
                    :model-value="poskoAktifId"
                    :items="daftarPosko"
                    item-title="nama_posko"
                    item-value="id"
                    label="Posko"
                    hide-details
                    style="min-width: 210px"
                    @update:model-value="gantiPosko"
                />
                <v-btn
                    color="primary"
                    prepend-icon="mdi-plus"
                    @click="dialogTerbuka = true"
                >
                    Buat Tagihan
                </v-btn>
            </div>
        </div>

        <v-alert v-if="daftarTagihan.length === 0" type="info" variant="tonal">
            Belum ada tagihan kas iuran pada posko ini.
        </v-alert>

        <v-card
            v-for="tagihan in daftarTagihan"
            :key="tagihan.id"
            variant="outlined"
        >
            <v-card-title
                class="d-flex align-center justify-space-between flex-wrap"
            >
                <div>
                    <span>{{ tagihan.title }}</span>
                    <v-chip size="small" color="primary" class="ml-2">
                        {{ formatRupiah(tagihan.amount) }}
                    </v-chip>
                </div>
                <div class="d-flex align-center gap-2">
                    <span class="text-caption text-medium-emphasis">
                        Jatuh tempo: {{ formatTanggal(tagihan.due_date) }}
                    </span>
                    <v-btn
                        icon="mdi-delete"
                        size="small"
                        variant="text"
                        color="error"
                        @click="hapusTagihan(tagihan)"
                    />
                </div>
            </v-card-title>
            <v-card-subtitle v-if="tagihan.description">
                {{ tagihan.description }}
            </v-card-subtitle>

            <v-table density="comfortable" class="mt-2">
                <thead>
                    <tr>
                        <th>Anggota</th>
                        <th>Status</th>
                        <th>Bukti Transfer</th>
                        <th class="text-right">Verifikasi</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="item in tagihan.pembayaran" :key="item.id">
                        <td>
                            <div class="font-weight-medium">
                                {{ item.user?.name ?? '-' }}
                            </div>
                            <div class="text-caption text-medium-emphasis">
                                {{ item.user?.npm_or_nidn ?? '-' }}
                            </div>
                        </td>
                        <td>
                            <v-chip
                                size="small"
                                :color="
                                    item.status === 'paid'
                                        ? 'success'
                                        : item.status === 'pending'
                                          ? 'warning'
                                          : 'error'
                                "
                            >
                                {{
                                    item.status === 'paid'
                                        ? 'Lunas'
                                        : item.status === 'pending'
                                          ? 'Menunggu Verifikasi'
                                          : 'Belum Bayar'
                                }}
                            </v-chip>
                        </td>
                        <td>
                            <v-btn
                                v-if="item.proof_object_key"
                                size="x-small"
                                variant="tonal"
                                prepend-icon="mdi-file-eye"
                                :href="
                                    BayarKasIuranController.unduhBukti.url(
                                        item.id,
                                    )
                                "
                                target="_blank"
                            >
                                Lihat Bukti
                            </v-btn>
                            <span v-else class="text-caption">-</span>
                        </td>
                        <td class="text-right whitespace-nowrap">
                            <v-btn
                                v-if="item.status !== 'paid'"
                                size="small"
                                color="success"
                                variant="tonal"
                                class="mr-1"
                                @click="verifikasi(item.id, 'paid')"
                            >
                                Tandai Lunas
                            </v-btn>
                            <v-btn
                                v-if="item.status !== 'unpaid'"
                                size="small"
                                color="warning"
                                variant="text"
                                @click="verifikasi(item.id, 'unpaid')"
                            >
                                Batalkan
                            </v-btn>
                        </td>
                    </tr>
                </tbody>
            </v-table>
        </v-card>

        <v-dialog v-model="dialogTerbuka" max-width="520">
            <v-card>
                <v-card-title>Buat Tagihan Iuran Kas</v-card-title>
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
                        v-model="form.title"
                        label="Judul Tagihan"
                        placeholder="Iuran Kas Minggu ke-1"
                        :error-messages="form.errors.title"
                        class="mt-3"
                    />
                    <v-text-field
                        v-model.number="form.amount"
                        label="Nominal per Anggota (Rp)"
                        type="number"
                        :error-messages="form.errors.amount"
                        class="mt-3"
                    />
                    <v-text-field
                        v-model="form.due_date"
                        label="Batas Tanggal Bayar"
                        type="date"
                        :error-messages="form.errors.due_date"
                        class="mt-3"
                    />
                    <v-textarea
                        v-model="form.description"
                        label="Keterangan / Nomor Rekening"
                        rows="2"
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
                        @click="simpanTagihan"
                    >
                        Terbitkan Tagihan
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>
    </div>
</template>
