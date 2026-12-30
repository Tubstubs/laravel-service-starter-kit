import { router } from '@inertiajs/vue3';
import type { MaybeRefOrGetter } from 'vue';
import { onBeforeUnmount, onMounted, toValue } from 'vue';

const message = 'You have changes that are not saved. Leave this page anyway?';

/**
 * Warns before leaving a page with unsaved changes: closing the tab, or following a link.
 * Pass the form's `isDirty`. Saving the form clears it, so the warning does not fire after a save.
 */
export function useUnsavedChanges(isDirty: MaybeRefOrGetter<boolean>): void {
    const warnOnClose = (event: BeforeUnloadEvent): void => {
        if (toValue(isDirty)) {
            event.preventDefault();
        }
    };

    let stop: (() => void) | undefined;

    onMounted(() => {
        window.addEventListener('beforeunload', warnOnClose);
        stop = router.on('before', (event) => {
            // Reloads of the same page (saving, filtering) are not leaving.
            if (
                toValue(isDirty) &&
                event.detail.visit.method === 'get' &&
                !window.confirm(message)
            ) {
                event.preventDefault();
            }
        });
    });

    onBeforeUnmount(() => {
        window.removeEventListener('beforeunload', warnOnClose);
        stop?.();
    });
}
