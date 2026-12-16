<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import KelolaDataAnggotaController from '@/actions/App/Http/Controllers/KelolaDataAnggotaController';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Data Anggota',
                href: KelolaDataAnggotaController.tampilkan(),
            },
        ],
    },
});

type PeranOpsi = { id: number; name: string; display_name: string };
type PoskoOpsi = { id: number; nama_posko: string };
type DivisiOpsi = { id: number; posko_id: number; name: string };
type AnggotaItem = {
    id: number;
    name: string;
    email: string;
    npm_or_nidn: string | null;
    custom_role_id: number | null;
    posko_id: number | null;
    division_id: number | null;
    is_verified: boolean;
    device_id: string | null;
    passkeys_count: number;
    custom_role?: PeranOpsi | null;
    posko?: PoskoOpsi | null;
    division?: DivisiOpsi | null;
};

const props = defineProps<{
    daftarAnggota: AnggotaItem[];
    daftarPeran: PeranOpsi[];
    daftarPosko: PoskoOpsi[];
    daftarDivisi: DivisiOpsi[];
    filterPoskoId: number | null;
    filterPeran: string | null;
}>();

const dialogTerbuka = ref(false);
const modeEditId = ref<number | null>(null);

const form = useForm({
    name: '',
    email: '',
    npm_or_nidn: '',
    password: '',
    custom_role_id: (props.daftarPeran.find((r) => r.name === 'mahasiswa')
        ?.id ?? null) as number | null,
    posko_id: (props.daftarPosko[0]?.id ?? null) as number | null,
    division_id: null as number | null,
    is_verified: true,
});

const peranTerpilih = computed(
    () => props.daftarPeran.find((r) => r.id === form.custom_role_id)?.name,
);

const divisiTersaring = computed(() =>
    props.daftarDivisi.filter((d) => d.posko_id === form.posko_id),
);

function terapkanFilter(poskoId: number | null, peran: string | null): void {
    const query: Record<string, string | number> = {};
    if (poskoId) query.posko_id = poskoId;
    if (peran) query.peran = peran;
    router.get(
        KelolaDataAnggotaController.tampilkan.url({ query }),
        {},
        { preserveState: true },
    );
}

function bukaTambah(): void {
    modeEditId.value = null;
    form.reset();
    form.clearErrors();
    dialogTerbuka.value = true;
}

function bukaEdit(item: AnggotaItem): void {
    modeEditId.value = item.id;
    form.name = item.name;
    form.email = item.email;
    form.npm_or_nidn = item.npm_or_nidn ?? '';
    form.password = '';
    form.custom_role_id = item.custom_role_id;
    form.posko_id = item.posko_id;
    form.division_id = item.division_id;
    form.is_verified = item.is_verified;
    form.clearErrors();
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
            KelolaDataAnggotaController.perbarui.url(modeEditId.value),
            opsi,
        );
    } else {
        form.post(KelolaDataAnggotaController.simpan.url(), opsi);
    }
}

function toggleStatus(item: AnggotaItem): void {
    router.patch(
        KelolaDataAnggotaController.ubahStatusAktif.url(item.id),
        {},
        { preserveScroll: true },
    );
}

function resetPerangkat(item: AnggotaItem): void {
    if (!confirm(`Reset ikatan perangkat milik ${item.name}?`)) return;
    router.patch(
        KelolaDataAnggotaController.resetPerangkat.url(item.id),
        {},
        { preserveScroll: true },
    );
}

function hapusAnggota(item: AnggotaItem): void {
    if (!confirm(`Hapus akun "${item.name}"?`)) return;
    router.delete(KelolaDataAnggotaController.hapus.url(item.id), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Kelola Data Anggota & Akun" />

    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold">
                    Manajemen Akun &amp; Anggota Terpusat
                </h1>
                <p class="text-sm text-muted-foreground">
                    Tambah/kelola akun Admin, DPL, dan Mahasiswa, aktifkan akun,
                    atau reset ikatan perangkat presensi.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <v-select
                    :model-value="filterPoskoId"
                    :items="daftarPosko"
                    item-title="nama_posko"
                    item-value="id"
                    label="Posko"
                    clearable
                    hide-details
                    style="min-width: 190px"
                    @update:model-value="(v) => terapkanFilter(v, filterPeran)"
                />
                <v-select
                    :model-value="filterPeran"
                    :items="daftarPeran"
                    item-title="display_name"
                    item-value="name"
                    label="Peran"
                    clearable
                    hide-details
                    style="min-width: 180px"
                    @update:model-value="
                        (v) => terapkanFilter(filterPoskoId, v)
                    "
                />
                <v-btn
                    color="primary"
                    prepend-icon="mdi-account-plus"
                    @click="bukaTambah"
                >
                    Tambah Akun
                </v-btn>
            </div>
        </div>

        <v-card variant="outlined">
            <v-table>
                <thead>
                    <tr>
                        <th>Nama &amp; Email</th>
                        <th>NPM / NIDN</th>
                        <th>Peran</th>
                        <th>Posko / Divisi</th>
                        <th>Perangkat &amp; Passkey</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="item in daftarAnggota" :key="item.id">
                        <td>
                            <div class="font-weight-medium">
                                {{ item.name }}
                            </div>
                            <div class="text-caption text-medium-emphasis">
                                {{ item.email }}
                            </div>
                        </td>
                        <td>{{ item.npm_or_nidn ?? '-' }}</td>
                        <td>
                            <v-chip size="small" color="primary">
                                {{ item.custom_role?.display_name ?? '-' }}
                            </v-chip>
                        </td>
                        <td class="text-caption">
                            {{
                                item.posko?.nama_posko ?? 'Multi-Posko / Pusat'
                            }}
                            <div
                                v-if="item.division"
                                class="text-medium-emphasis"
                            >
                                Divisi {{ item.division.name }}
                            </div>
                        </td>
                        <td class="text-caption">
                            <v-chip
                                size="x-small"
                                :color="item.device_id ? 'info' : 'default'"
                            >
                                {{
                                    item.device_id
                                        ? 'Perangkat Terikat'
                                        : 'Belum Terikat'
                                }}
                            </v-chip>
                            <v-chip
                                size="x-small"
                                :color="
                                    item.passkeys_count > 0
                                        ? 'success'
                                        : 'default'
                                "
                                class="ml-1"
                            >
                                Passkey: {{ item.passkeys_count }}
                            </v-chip>
                        </td>
                        <td>
                            <v-chip
                                size="small"
                                :color="item.is_verified ? 'success' : 'error'"
                                class="cursor-pointer"
                                @click="toggleStatus(item)"
                            >
                                {{ item.is_verified ? 'Aktif' : 'Nonaktif' }}
                            </v-chip>
                        </td>
                        <td class="text-right">
                            <v-btn
                                v-if="item.device_id"
                                icon="mdi-cellphone-link-off"
                                size="small"
                                variant="text"
                                color="warning"
                                title="Reset Perangkat"
                                @click="resetPerangkat(item)"
                            />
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
                                @click="hapusAnggota(item)"
                            />
                        </td>
                    </tr>
                </tbody>
            </v-table>
        </v-card>

        <v-dialog v-model="dialogTerbuka" max-width="600">
            <v-card>
                <v-card-title>
                    {{ modeEditId ? 'Edit Akun Pengguna' : 'Tambah Akun Baru' }}
                </v-card-title>
                <v-card-text>
                    <v-row dense>
                        <v-col cols="12" sm="6">
                            <v-text-field
                                v-model="form.name"
                                label="Nama Lengkap"
                                :error-messages="form.errors.name"
                            />
                        </v-col>
                        <v-col cols="12" sm="6">
                            <v-text-field
                                v-model="form.npm_or_nidn"
                                label="NPM / NIDN"
                                :error-messages="form.errors.npm_or_nidn"
                            />
                        </v-col>
                        <v-col cols="12" sm="6">
                            <v-text-field
                                v-model="form.email"
                                label="Email"
                                type="email"
                                :error-messages="form.errors.email"
                            />
                        </v-col>
                        <v-col cols="12" sm="6">
                            <v-text-field
                                v-model="form.password"
                                :label="
                                    modeEditId
                                        ? 'Kata Sandi Baru (opsional)'
                                        : 'Kata Sandi (min. 8 karakter)'
                                "
                                type="password"
                                :error-messages="form.errors.password"
                            />
                        </v-col>
                        <v-col cols="12" sm="6">
                            <v-select
                                v-model="form.custom_role_id"
                                :items="daftarPeran"
                                item-title="display_name"
                                item-value="id"
                                label="Peran"
                                :error-messages="form.errors.custom_role_id"
                            />
                        </v-col>
                        <v-col v-if="peranTerpilih !== 'dpl'" cols="12" sm="6">
                            <v-select
                                v-model="form.posko_id"
                                :items="daftarPosko"
                                item-title="nama_posko"
                                item-value="id"
                                label="Posko"
                                clearable
                                :error-messages="form.errors.posko_id"
                            />
                        </v-col>
                        <v-col v-if="peranTerpilih !== 'dpl'" cols="12" sm="6">
                            <v-select
                                v-model="form.division_id"
                                :items="divisiTersaring"
                                item-title="name"
                                item-value="id"
                                label="Divisi"
                                clearable
                                :error-messages="form.errors.division_id"
                            />
                        </v-col>
                        <v-col cols="12" sm="6" class="d-flex align-center">
                            <v-switch
                                v-model="form.is_verified"
                                color="success"
                                label="Akun Aktif"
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
