<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import BayarKasIuranController from '@/actions/App/Http/Controllers/BayarKasIuranController';
import { formatRupiah, formatTanggal } from '@/lib/format';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Bayar Iuran Kas',
                href: BayarKasIuranController.tampilkan(),
            },
        ],
    },
});

type TagihanSayaItem = {
    id: number;
    status: 'unpaid' | 'pending' | 'paid';
    proof_object_key: string | null;
    paid_at: string | null;
    cash_due?: {
        id: number;
        title: string;
        amount: number;
        due_date: string;
        description: string | null;
    } | null;
};

defineProps<{
    daftarTagihanSaya: TagihanSayaItem[];
}>();

const dialogUnggah = ref(false);
const itemTerpilih = ref<TagihanSayaItem | null>(null);

const form = useForm({
    bukti_bayar: null as File | null,
});

function bukaUnggah(item: TagihanSayaItem): void {
    itemTerpilih.value = item;
    form.reset();
    form.clearErrors();
    dialogUnggah.value = true;
}

function pilihBerkas(files: File | File[] | null): void {
    form.bukti_bayar = Array.isArray(files) ? (files[0] ?? null) : files;
}

function kirimBukti(): void {
    if (!itemTerpilih.value) return;
    form.post(BayarKasIuranController.unggahBukti.url(itemTerpilih.value.id), {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            dialogUnggah.value = false;
        },
    });
}
</script>

<template>
    <Head title="Pembayaran Iuran Kas Saya" />

    <div class="space-y-4">
        <div>
            <h1 class="text-2xl font-bold">Tagihan Iuran Kas Saya</h1>
            <p class="text-sm text-muted-foreground">
                Unggah bukti transfer iuran kas posko (JPG/PNG/PDF, maks. 5MB)
                untuk diverifikasi oleh pengurus posko.
            </p>
        </div>

        <v-card variant="outlined">
            <v-table>
                <thead>
                    <tr>
                        <th>Tagihan</th>
                        <th>Jatuh Tempo</th>
                        <th class="text-right">Nominal</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="item in daftarTagihanSaya" :key="item.id">
                        <td>
                            <div class="font-weight-medium">
                                {{ item.cash_due?.title ?? '-' }}
                            </div>
                            <div class="text-caption text-medium-emphasis">
                                {{ item.cash_due?.description ?? '-' }}
                            </div>
                        </td>
                        <td>{{ formatTanggal(item.cash_due?.due_date) }}</td>
                        <td class="font-weight-medium text-right">
                            {{ formatRupiah(item.cash_due?.amount) }}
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
                                          : 'Belum Dibayar'
                                }}
                            </v-chip>
                        </td>
                        <td class="text-right whitespace-nowrap">
                            <v-btn
                                v-if="item.proof_object_key"
                                size="small"
                                variant="text"
                                prepend-icon="mdi-download"
                                :href="
                                    BayarKasIuranController.unduhBukti.url(
                                        item.id,
                                    )
                                "
                                target="_blank"
                            >
                                Bukti
                            </v-btn>
                            <v-btn
                                v-if="item.status !== 'paid'"
                                size="small"
                                color="primary"
                                variant="tonal"
                                prepend-icon="mdi-upload"
                                @click="bukaUnggah(item)"
                            >
                                {{
                                    item.proof_object_key
                                        ? 'Unggah Ulang'
                                        : 'Unggah Bukti'
                                }}
                            </v-btn>
                        </td>
                    </tr>
                    <tr v-if="daftarTagihanSaya.length === 0">
                        <td
                            colspan="5"
                            class="text-medium-emphasis text-center"
                        >
                            Tidak ada tagihan kas untuk akun Anda.
                        </td>
                    </tr>
                </tbody>
            </v-table>
        </v-card>

        <v-dialog v-model="dialogUnggah" max-width="480">
            <v-card>
                <v-card-title>Unggah Bukti Pembayaran</v-card-title>
                <v-card-text>
                    <div class="text-body-2 mb-3">
                        Tagihan:
                        <strong>{{ itemTerpilih?.cash_due?.title }}</strong>
                        ({{ formatRupiah(itemTerpilih?.cash_due?.amount) }})
                    </div>
                    <v-file-input
                        label="Pilih Bukti Bayar (JPG/PNG/PDF, maks 5MB)"
                        accept=".jpg,.jpeg,.png,.pdf"
                        prepend-icon="mdi-receipt-text"
                        :error-messages="form.errors.bukti_bayar"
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
                        :disabled="!form.bukti_bayar"
                        @click="kirimBukti"
                    >
                        Kirim Bukti
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>
    </div>
</template>
