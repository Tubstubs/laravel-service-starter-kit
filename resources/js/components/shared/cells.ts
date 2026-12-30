import { h } from 'vue';
import type { VNode } from 'vue';

/** A value, or a quiet stand-in when there is none. */
export function valueCell(value: string | null, empty = 'None'): VNode {
    return value
        ? h('span', value)
        : h('span', { class: 'text-muted-foreground' }, empty);
}

/** Longer text that wraps instead of widening the table. */
export function textCell(value: string | null, empty = 'None'): VNode {
    return h('div', { class: 'whitespace-normal sm:min-w-48' }, [
        valueCell(value, empty),
    ]);
}

/** A number, with what it counts shown on phones, where there is no column header. */
export function countCell(count: number, phoneLabel: string): VNode {
    return h('span', { class: 'tabular-nums' }, [
        String(count),
        h('span', { class: 'sm:hidden' }, ` ${phoneLabel}`),
    ]);
}
