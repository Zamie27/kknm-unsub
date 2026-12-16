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
                    primary: '#0f766e',
                    secondary: '#0369a1',
                    success: '#15803d',
                    warning: '#b45309',
                    error: '#b91c1c',
                    info: '#0284c7',
                },
            },
            dark: {
                dark: true,
                colors: {
                    primary: '#2dd4bf',
                    secondary: '#38bdf8',
                    success: '#4ade80',
                    warning: '#fbbf24',
                    error: '#f87171',
                    info: '#38bdf8',
                },
            },
        },
    },
    defaults: {
        VCard: {
            rounded: 'lg',
            elevation: 0,
            border: true,
        },
        VBtn: {
            rounded: 'md',
        },
        VTextField: {
            variant: 'outlined',
            density: 'comfortable',
            hideDetails: 'auto',
        },
        VTextarea: {
            variant: 'outlined',
            density: 'comfortable',
            hideDetails: 'auto',
        },
        VSelect: {
            variant: 'outlined',
            density: 'comfortable',
            hideDetails: 'auto',
        },
    },
});
