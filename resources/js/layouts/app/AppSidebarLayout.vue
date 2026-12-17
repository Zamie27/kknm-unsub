<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { watch } from 'vue';
import { toast } from 'vue-sonner';
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
import { Toaster } from '@/components/ui/sonner';
import { useAppearance } from '@/composables/useAppearance';
import type { BreadcrumbItem } from '@/types';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

const page = usePage();
const { resolvedAppearance } = useAppearance();

watch(
    () => page.props.flash,
    (flash) => {
        if (flash?.sukses) {
            toast.success(flash.sukses);
        }
        if (flash?.galat) {
            toast.error(flash.galat);
        }
    },
    { immediate: true, deep: true },
);
</script>

<template>
    <v-app :theme="resolvedAppearance">
        <AppShell variant="sidebar">
            <AppSidebar />
            <AppContent variant="sidebar" class="min-w-0 overflow-x-clip">
                <AppSidebarHeader :breadcrumbs="breadcrumbs" />
                <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
                    <slot />
                </div>
            </AppContent>
            <Toaster rich-colors position="top-right" />
        </AppShell>
    </v-app>
</template>
