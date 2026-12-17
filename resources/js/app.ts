import { createInertiaApp } from '@inertiajs/vue3';
import { initializeTheme } from '@/composables/useAppearance';
import AppLayout from '@/layouts/AppLayout.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { initializeFlashToast } from '@/lib/flashToast';
import { vuetify } from '@/plugins/vuetify';

const appName = import.meta.env.VITE_APP_NAME || 'KKNM UNSUB';

function sinkronkanTemaVuetify(): void {
    const isDark = document.documentElement.classList.contains('dark');
    document.documentElement.dataset.colorScheme = isDark ? 'dark' : 'light';
    void vuetify.theme.change(isDark ? 'dark' : 'light');
}

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            case name === 'Welcome':
                return null;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            default:
                return AppLayout;
        }
    },
    withApp: (app) => {
        app.use(vuetify);
        app.directive('focus', {
            mounted: (el: HTMLElement, shouldFocus) => {
                if (shouldFocus.value !== false) {
                    el.focus();
                }
            },
        });
    },
    progress: {
        color: '#0f766e',
    },
});

initializeTheme();
sinkronkanTemaVuetify();

if (typeof MutationObserver !== 'undefined') {
    const observer = new MutationObserver(sinkronkanTemaVuetify);
    observer.observe(document.documentElement, {
        attributes: true,
        attributeFilter: ['class'],
    });
}

initializeFlashToast();

if (typeof window !== 'undefined' && 'serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {
            // Abaikan bila SW tidak didukung di konteks non-HTTPS
        });
    });
}
