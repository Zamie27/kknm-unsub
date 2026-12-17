<script setup lang="ts">
import FullCalendar from '@fullcalendar/vue3';
import dayGridPlugin from '@fullcalendar/vue3/daygrid';
import interactionPlugin from '@fullcalendar/vue3/interaction';
import listPlugin from '@fullcalendar/vue3/list';
import '@fullcalendar/vue3/skeleton.css';
import classicTheme from '@fullcalendar/vue3/themes/classic';
import '@fullcalendar/vue3/themes/classic/palette.css';
import '@fullcalendar/vue3/themes/classic/theme.css';
import timeGridPlugin from '@fullcalendar/vue3/timegrid';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import KelolaKalenderAgendaController from '@/actions/App/Http/Controllers/KelolaKalenderAgendaController';
import { formatTanggalJam } from '@/lib/format';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Kalender Agenda',
                href: KelolaKalenderAgendaController.tampilkan(),
            },
        ],
    },
});

type PoskoOpsi = { id: number; nama_posko: string };
type AgendaItem = {
    id: number;
    posko_id: number;
    title: string;
    description: string | null;
    location: string | null;
    start_datetime: string;
    end_datetime: string;
    pembuat?: { id: number; name: string } | null;
};

const props = defineProps<{
    daftarPosko: PoskoOpsi[];
    poskoAktifId: number | null;
    daftarAgenda: AgendaItem[];
}>();

const page = usePage();
const adalahAdmin = computed(() => page.props.auth.peran === 'admin');
const dialogTerbuka = ref(false);
const modeEditId = ref<number | null>(null);
const agendaDetail = ref<AgendaItem | null>(null);

const form = useForm({
    posko_id: props.poskoAktifId ?? props.daftarPosko[0]?.id ?? null,
    title: '',
    description: '',
    location: '',
    start_datetime: '',
    end_datetime: '',
});

function keInputDatetime(iso: string): string {
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) return '';
    const pad = (n: number) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
}

function gantiPosko(poskoId: number): void {
    router.get(
        KelolaKalenderAgendaController.tampilkan.url({
            query: { posko_id: poskoId },
        }),
        {},
        { preserveState: true },
    );
}

function bukaTambah(tanggalAwal?: string): void {
    modeEditId.value = null;
    agendaDetail.value = null;
    form.reset();
    form.posko_id = props.poskoAktifId ?? props.daftarPosko[0]?.id ?? null;
    const base = tanggalAwal ?? new Date().toISOString().slice(0, 10);
    form.start_datetime = `${base}T09:00`;
    form.end_datetime = `${base}T11:00`;
    dialogTerbuka.value = true;
}

function bukaEdit(item: AgendaItem): void {
    modeEditId.value = item.id;
    agendaDetail.value = item;
    form.posko_id = item.posko_id;
    form.title = item.title;
    form.description = item.description ?? '';
    form.location = item.location ?? '';
    form.start_datetime = keInputDatetime(item.start_datetime);
    form.end_datetime = keInputDatetime(item.end_datetime);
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
            KelolaKalenderAgendaController.perbarui.url(modeEditId.value),
            opsi,
        );
    } else {
        form.post(KelolaKalenderAgendaController.simpan.url(), opsi);
    }
}

function hapusAgenda(item: AgendaItem): void {
    if (!confirm(`Hapus agenda "${item.title}"?`)) return;
    router.delete(KelolaKalenderAgendaController.hapus.url(item.id), {
        preserveScroll: true,
        onSuccess: () => {
            dialogTerbuka.value = false;
        },
    });
}

const opsiKalender = computed(() => ({
    plugins: [
        classicTheme,
        dayGridPlugin,
        timeGridPlugin,
        listPlugin,
        interactionPlugin,
    ],
    initialView: 'dayGridMonth',
    locale: 'id',
    headerToolbar: {
        left: 'prev,next today',
        center: 'title',
        right: 'dayGridMonth,timeGridWeek,listWeek',
    },
    events: props.daftarAgenda.map((a) => ({
        id: String(a.id),
        title: a.title,
        start: a.start_datetime,
        end: a.end_datetime,
    })),
    dateClick: (info: { dateStr: string }) => {
        if (adalahAdmin.value) {
            bukaTambah(info.dateStr.slice(0, 10));
        }
    },
    eventClick: (info: { event: { id: string } }) => {
        const found = props.daftarAgenda.find(
            (a) => String(a.id) === info.event.id,
        );
        if (found) {
            bukaEdit(found);
        }
    },
}));
</script>

<template>
    <Head title="Kalender Agenda Kegiatan" />

    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold">Kalender Agenda Kegiatan</h1>
                <p class="text-sm text-muted-foreground">
                    Jadwal kegiatan posko dalam tampilan bulan, minggu, dan
                    daftar agenda.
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
                    prepend-icon="mdi-calendar-plus"
                    @click="bukaTambah()"
                >
                    Tambah Agenda
                </v-btn>
            </div>
        </div>

        <v-card variant="outlined" class="pa-4">
            <FullCalendar :options="opsiKalender" />
        </v-card>

        <v-dialog v-model="dialogTerbuka" max-width="540">
            <v-card>
                <v-card-title>
                    {{
                        adalahAdmin
                            ? modeEditId
                                ? 'Edit Agenda Kegiatan'
                                : 'Tambah Agenda Kegiatan'
                            : 'Detail Agenda Kegiatan'
                    }}
                </v-card-title>
                <v-card-text>
                    <template v-if="adalahAdmin">
                        <v-text-field
                            v-model="form.title"
                            label="Judul Agenda"
                            :error-messages="form.errors.title"
                        />
                        <v-text-field
                            v-model="form.location"
                            label="Lokasi"
                            class="mt-3"
                        />
                        <v-row dense class="mt-1">
                            <v-col cols="12" sm="6">
                                <v-text-field
                                    v-model="form.start_datetime"
                                    label="Waktu Mulai"
                                    type="datetime-local"
                                    :error-messages="form.errors.start_datetime"
                                />
                            </v-col>
                            <v-col cols="12" sm="6">
                                <v-text-field
                                    v-model="form.end_datetime"
                                    label="Waktu Selesai"
                                    type="datetime-local"
                                    :error-messages="form.errors.end_datetime"
                                />
                            </v-col>
                        </v-row>
                        <v-textarea
                            v-model="form.description"
                            label="Deskripsi"
                            rows="3"
                            class="mt-2"
                        />
                    </template>
                    <template v-else-if="agendaDetail">
                        <div class="text-h6">{{ agendaDetail.title }}</div>
                        <div class="text-body-2 mt-2">
                            <strong>Waktu:</strong>
                            {{ formatTanggalJam(agendaDetail.start_datetime) }}
                            —
                            {{ formatTanggalJam(agendaDetail.end_datetime) }}
                        </div>
                        <div class="text-body-2 mt-1">
                            <strong>Lokasi:</strong>
                            {{ agendaDetail.location ?? '-' }}
                        </div>
                        <p class="text-body-2 text-medium-emphasis mt-3">
                            {{ agendaDetail.description ?? '-' }}
                        </p>
                    </template>
                </v-card-text>
                <v-card-actions>
                    <v-btn
                        v-if="adalahAdmin && agendaDetail"
                        color="error"
                        variant="text"
                        @click="hapusAgenda(agendaDetail)"
                    >
                        Hapus
                    </v-btn>
                    <v-spacer />
                    <v-btn variant="text" @click="dialogTerbuka = false">
                        Tutup
                    </v-btn>
                    <v-btn
                        v-if="adalahAdmin"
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
