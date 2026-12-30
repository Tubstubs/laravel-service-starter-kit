import { createInertiaApp, router } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import type { DefineComponent } from 'vue';
import { createApp, h, nextTick } from 'vue';
import '../css/app.css';
import { initializeDisplaySettings } from '@/composables/useDisplaySettings';
import { initializeFlashToast } from '@/lib/flashToast';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: (name) =>
        resolvePageComponent(
            `./pages/${name}.vue`,
            import.meta.glob<DefineComponent>('./pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        initializeDisplaySettings(props.initialPage.props);

        createApp({ render: () => h(App, props) })
            .use(plugin)
            .mount(el);
    },
    progress: {
        color: '#4B5563',
    },
});

// A saved change, a delete, a sign-in or a sign-out clears everything loaded ahead of time, so a
// shared computer never shows old data or someone else's pages.
let wrote = false;
router.on('before', (event) => {
    wrote = wrote || event.detail.visit.method !== 'get';
});
router.on('success', () => {
    if (wrote) {
        router.flushAll();
        wrote = false;
    }
});

// After a failed save, move focus to the first field with an error. The error event comes before
// the form shows its errors, so wait for the visit to finish and the page to redraw. A dialog that
// is open comes first, and a field near an edge is scrolled to the middle.
let failed = false;
router.on('error', () => {
    failed = true;
});
router.on('finish', () => {
    if (!failed) {
        return;
    }

    failed = false;
    void nextTick(() => {
        const field =
            document.querySelector<HTMLElement>(
                '[role="dialog"] [aria-invalid="true"]',
            ) ?? document.querySelector<HTMLElement>('[aria-invalid="true"]');

        if (!field) {
            return;
        }

        field.focus({ preventScroll: true });

        const { top, bottom } = field.getBoundingClientRect();

        // Clear of the top bar above and of a sticky save bar below.
        if (top < 80 || bottom > window.innerHeight - 96) {
            field.scrollIntoView({ block: 'center' });
        }
    });
});

// Show toasts the server flashes with Inertia::flash('toast', [...])...
initializeFlashToast();
