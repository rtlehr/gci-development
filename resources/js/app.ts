import { defineComponent } from 'vue';
import { initializeModuleFrontendRuntime } from '@/lib/moduleFrontendRuntime';
import { createInertiaApp } from '@inertiajs/vue3';
import { initializeTheme } from '@/composables/useAppearance';
import AppLayout from '@/layouts/AppLayout.vue';
import PublicPortalLayout from '@/layouts/PublicPortalLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

// The generic module host chooses its own Core layout from authorized metadata.
const ModuleHostLayout = defineComponent({
    setup: (_, { slots }) => () => slots.default?.(),
});

initializeModuleFrontendRuntime();

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            case name === 'Modules/Host':
                return ModuleHostLayout;
            case name.startsWith('Public/'):
                return PublicPortalLayout;
            case name.startsWith('Portal/'):
                return PublicPortalLayout;
            case name.startsWith('auth/'):
                return PublicPortalLayout;
            case name.startsWith('settings/'):
                return [PublicPortalLayout, SettingsLayout];
            default:
                return AppLayout;
        }
    },
    progress: {
        color: '#4B5563',
    },
});

// This will set light / dark mode on page load...
initializeTheme();
