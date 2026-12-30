import { onBeforeUnmount, onMounted, watch } from 'vue';

/**
 * Puts a list back where the person left it when they come back with the browser's Back button.
 *
 * Inertia restores the scroll position when the page appears, but a list that is still loading is
 * too short to scroll that far, and the clamped positions then overwrite the saved one. So while the
 * content is loaded this keeps its own copy of the position, per address, and puts the page back
 * there once the content arrives after Back.
 */

const BACK_WINDOW_MS = 5000;
let lastBackAt = -Infinity;

if (typeof window !== 'undefined') {
    window.addEventListener('popstate', () => {
        lastBackAt = performance.now();
    });
}

function storageKey(): string {
    return `app.scroll.${window.location.pathname}${window.location.search}`;
}

export function useRestoreScrollWhenLoaded(loaded: () => boolean): void {
    // Read before anything scrolls: Inertia's own restore may overwrite the stored value.
    const cameBack = performance.now() - lastBackAt < BACK_WINDOW_MS;
    const top = cameBack
        ? Number(sessionStorage.getItem(storageKey()) ?? 0)
        : 0;
    let restoring = top > 0;

    function remember(): void {
        if (loaded() && !restoring) {
            sessionStorage.setItem(
                storageKey(),
                String(Math.round(window.scrollY)),
            );
        }
    }

    function restore(): void {
        let frames = 0;
        const step = (): void => {
            window.scrollTo(0, top);

            if (Math.abs(window.scrollY - top) > 1 && frames++ < 60) {
                window.requestAnimationFrame(step);

                return;
            }

            restoring = false;
        };
        window.requestAnimationFrame(step);
    }

    onMounted(() => {
        window.addEventListener('scroll', remember, { passive: true });

        if (top > 0 && loaded()) {
            restore();
        }
    });
    onBeforeUnmount(() => window.removeEventListener('scroll', remember));

    // Rows that arrive after the page appears: restore once they are there.
    watch(loaded, (isLoaded, wasLoaded) => {
        if (isLoaded && !wasLoaded && top > 0) {
            restore();
        }
    });
}
