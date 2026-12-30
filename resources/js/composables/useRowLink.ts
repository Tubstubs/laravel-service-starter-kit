import { router } from '@inertiajs/vue3';
import type { InertiaLinkProps } from '@inertiajs/vue3';
import { toUrl } from '@/lib/utils';

export type RowHref = NonNullable<InertiaLinkProps['href']>;

// Anything inside a row that has its own behavior keeps it: a click on one of these never
// opens the row.
const OWN_BEHAVIOR =
    'a, button, input, select, textarea, label, summary, [role="button"], [role="checkbox"], [role="menuitem"], [role="switch"], [data-row-ignore]';

function hitsOwnBehavior(event: MouseEvent): boolean {
    // Only look inside the row: an ancestor of the row never counts.
    const inner = (event.target as Element | null)?.closest(OWN_BEHAVIOR);

    return (
        !!inner && !!(event.currentTarget as Element | null)?.contains(inner)
    );
}

function isPlainRowClick(event: MouseEvent): boolean {
    return !(
        event.defaultPrevented ||
        event.button !== 0 ||
        hitsOwnBehavior(event) ||
        (window.getSelection()?.toString() ?? '') !== ''
    );
}

/**
 * Makes a whole table row open an entry's view page, as a convenience on top of the real link
 * in the main cell (that link stays the keyboard and screen reader way in; the row itself gets
 * no role and no tab stop).
 *
 * `rowLink(href)` returns the attributes to bind on the row. With no href (an entry that has no
 * view page) the row gets no hover highlight and no pointer, so it doesn't look clickable.
 * Ctrl, Cmd or Shift click and a middle click open a new tab. Selecting text doesn't navigate.
 */
export function rowLink(target: RowHref | (() => void) | null | undefined): {
    class: string;
    onClick?: (event: MouseEvent) => void;
    onAuxclick?: (event: MouseEvent) => void;
} {
    if (typeof target === 'function') {
        // An entry that opens a side panel: a plain click only (no new tab to open).
        return {
            class: 'cursor-pointer',
            onClick: (event) => {
                if (isPlainRowClick(event)) {
                    target();
                }
            },
        };
    }

    const url = target ? toUrl(target) : undefined;

    if (!url) {
        return { class: 'hover:bg-transparent' };
    }

    return {
        class: 'cursor-pointer',
        onClick: (event) => {
            if (!isPlainRowClick(event)) {
                return;
            }

            if (event.ctrlKey || event.metaKey || event.shiftKey) {
                window.open(url, '_blank', 'noopener');

                return;
            }

            router.visit(url);
        },
        onAuxclick: (event) => {
            if (event.button === 1 && !hitsOwnBehavior(event)) {
                window.open(url, '_blank', 'noopener');
            }
        },
    };
}
