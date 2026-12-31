<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    BookOpenText,
    CalendarDays,
    ClipboardCheck,
    FileArchive,
    Images,
    LayoutGrid,
    ListChecks,
    MapPin,
    QrCode,
    Receipt,
    ShieldCheck,
    Users,
    Wallet,
    Waypoints,
} from '@lucide/vue';
import { computed } from 'vue';
import AturKonfigurasiPoskoController from '@/actions/App/Http/Controllers/AturKonfigurasiPoskoController';
import BayarKasIuranController from '@/actions/App/Http/Controllers/BayarKasIuranController';
import GaleriKegiatanController from '@/actions/App/Http/Controllers/GaleriKegiatanController';
import KelolaDataAnggotaController from '@/actions/App/Http/Controllers/KelolaDataAnggotaController';
import KelolaDivisiController from '@/actions/App/Http/Controllers/KelolaDivisiController';
import KelolaDokumenController from '@/actions/App/Http/Controllers/KelolaDokumenController';
import KelolaKalenderAgendaController from '@/actions/App/Http/Controllers/KelolaKalenderAgendaController';
import KelolaKeuanganPoskoController from '@/actions/App/Http/Controllers/KelolaKeuanganPoskoController';
import KelolaLogbookHarianController from '@/actions/App/Http/Controllers/KelolaLogbookHarianController';
import KelolaProgramKerjaController from '@/actions/App/Http/Controllers/KelolaProgramKerjaController';
import KelolaTagihanKasController from '@/actions/App/Http/Controllers/KelolaTagihanKasController';
import MonitoringEvaluasiDplController from '@/actions/App/Http/Controllers/MonitoringEvaluasiDplController';
import PresensiGeofencingController from '@/actions/App/Http/Controllers/PresensiGeofencingController';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import type { NavItem } from '@/types';

const page = usePage();
const peran = computed(() => page.props.auth?.peran);

const mainNavItems = computed<NavItem[]>(() => {
    const items: NavItem[] = [
        {
            title: 'Dasbor',
            href: dashboard(),
            icon: LayoutGrid,
        },
    ];

    if (peran.value === 'admin') {
        items.push(
            {
                title: 'Konfigurasi Posko',
                href: AturKonfigurasiPoskoController.tampilkan(),
                icon: MapPin,
            },
            {
                title: 'Divisi Posko',
                href: KelolaDivisiController.tampilkan(),
                icon: Waypoints,
            },
            {
                title: 'Data Anggota',
                href: KelolaDataAnggotaController.tampilkan(),
                icon: Users,
            },
        );
    }

    if (peran.value === 'admin' || peran.value === 'dpl') {
        items.push({
            title: 'QR Presensi Posko',
            href: PresensiGeofencingController.tampilkanQr(),
            icon: QrCode,
        });
    }

    if (peran.value === 'mahasiswa' || peran.value === 'admin') {
        items.push(
            {
                title: 'Presensi Geofencing',
                href: PresensiGeofencingController.tampilkan(),
                icon: ShieldCheck,
            },
            {
                title: 'Logbook Harian',
                href: KelolaLogbookHarianController.tampilkan(),
                icon: BookOpenText,
            },
        );
    }

    if (peran.value === 'dpl' || peran.value === 'admin') {
        items.push({
            title: 'Monitoring DPL',
            href: MonitoringEvaluasiDplController.tampilkan(),
            icon: ClipboardCheck,
        });
    }

    items.push({
        title: 'Keuangan Posko',
        href: KelolaKeuanganPoskoController.tampilkan(),
        icon: Wallet,
    });

    if (peran.value === 'admin') {
        items.push({
            title: 'Kelola Tagihan Kas',
            href: KelolaTagihanKasController.tampilkan(),
            icon: Receipt,
        });
    }

    if (peran.value === 'mahasiswa' || peran.value === 'admin') {
        items.push({
            title: 'Bayar Iuran Kas',
            href: BayarKasIuranController.tampilkan(),
            icon: Receipt,
        });
    }

    items.push(
        {
            title: 'Arsip Dokumen',
            href: KelolaDokumenController.tampilkan(),
            icon: FileArchive,
        },
        {
            title: 'Program Kerja',
            href: KelolaProgramKerjaController.tampilkan(),
            icon: ListChecks,
        },
        {
            title: 'Kalender Agenda',
            href: KelolaKalenderAgendaController.tampilkan(),
            icon: CalendarDays,
        },
        {
            title: 'Galeri Kegiatan',
            href: GaleriKegiatanController.tampilkan(),
            icon: Images,
        },
    );

    return items;
});
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
