import { createInertiaApp } from '@inertiajs/vue3';
import { createApp, createSSRApp, h } from 'vue';
import type { DefineComponent } from 'vue';
import NavigationLoader from '@/components/NavigationLoader.vue';
import { initializeTheme } from '@/composables/useAppearance';
import AppLayout from '@/layouts/AppLayout.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { initializeBackgroundReloads } from '@/lib/backgroundReloads';
import { initializeCancelledDeferredProps } from '@/lib/cancelledDeferredProps';
import { initializeFlashToast } from '@/lib/flashToast';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

createInertiaApp({
    // Titles from the server's `head` prop already include the app name.
    title: (title) =>
        !title || title === appName
            ? appName
            : title.endsWith(` - ${appName}`)
              ? title
              : `${title} - ${appName}`,
    serverHead: true,
    resolve: (name) => {
        const pages = import.meta.glob<{ default: DefineComponent }>(
            './pages/**/*.vue',
        );

        const page = pages[`./pages/${name}.vue`];

        if (!page) {
            throw new Error(`Page not found: ${name}`);
        }

        return page();
    },
    setup({ el, App, props, plugin }) {
        const render = () => [h(App, props), h(NavigationLoader)];
        const app = el?.hasAttribute('data-server-rendered')
            ? createSSRApp({ render })
            : createApp({ render });

        app.use(plugin).mount(el);
    },
    layout: (name) => {
        switch (true) {
            case name === 'Welcome':
            case name === 'Contact':
            case name.startsWith('OpenTrips/'):
            case name.startsWith('SharedTrips/'):
            case name.startsWith('Travelers/'):
            case name.startsWith('legal/'):
                // Public pages, reachable by guests: they build their own
                // header instead of the authenticated AppLayout (sidebar,
                // NavUser, etc.), which assumes a logged-in user.
                return null;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            default:
                return AppLayout;
        }
    },
    progress: {
        color: '#4B5563',
    },
});

initializeTheme();
initializeFlashToast();
initializeBackgroundReloads();
initializeCancelledDeferredProps();
