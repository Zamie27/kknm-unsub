import '@mdi/font/css/materialdesignicons.css';
import { createVuetify } from 'vuetify';
import * as components from 'vuetify/components';
import * as directives from 'vuetify/directives';
import { aliases, mdi } from 'vuetify/iconsets/mdi';

export const vuetify = createVuetify({
    components,
    directives,
    icons: {
        defaultSet: 'mdi',
        aliases,
        sets: {
            mdi,
        },
    },
    theme: {
        defaultTheme: 'light',
        themes: {
            light: {
                dark: false,
                colors: {
                    background: '#f8fafc',
                    surface: '#ffffff',
                    'surface-light': '#f1f5f9',
                    'surface-variant': '#e2e8f0',
                    'on-background': '#0f172a',
                    'on-surface': '#0f172a',
                    primary: '#0f766e',
                    'on-primary': '#ffffff',
                    secondary: '#0369a1',
                    'on-secondary': '#ffffff',
                    success: '#15803d',
                    'on-success': '#ffffff',
                    warning: '#d97706',
                    'on-warning': '#ffffff',
                    error: '#dc2626',
                    'on-error': '#ffffff',
                    info: '#0284c7',
                    'on-info': '#ffffff',
                },
            },
            dark: {
                dark: true,
                colors: {
                    background: '#0b1120',
                    surface: '#111827',
                    'surface-light': '#1e293b',
                    'surface-variant': '#334155',
                    'on-background': '#f1f5f9',
                    'on-surface': '#f1f5f9',
                    primary: '#14b8a6',
                    'on-primary': '#042f2e',
                    secondary: '#38bdf8',
                    'on-secondary': '#082f49',
                    success: '#22c55e',
                    'on-success': '#052e16',
                    warning: '#f59e0b',
                    'on-warning': '#451a03',
                    error: '#ef4444',
                    'on-error': '#ffffff',
                    info: '#38bdf8',
                    'on-info': '#082f49',
                },
            },
        },
    },
    defaults: {
        VCard: {
            rounded: 'lg',
            elevation: 0,
            variant: 'outlined',
        },
        VBtn: {
            rounded: 'lg',
            elevation: 0,
        },
        VTextField: {
            variant: 'outlined',
            density: 'compact',
            hideDetails: 'auto',
        },
        VTextarea: {
            variant: 'outlined',
            density: 'compact',
            hideDetails: 'auto',
        },
        VSelect: {
            variant: 'outlined',
            density: 'compact',
            hideDetails: 'auto',
        },
        VFileInput: {
            variant: 'outlined',
            density: 'compact',
            hideDetails: 'auto',
        },
        VChip: {
            variant: 'tonal',
        },
    },
});
