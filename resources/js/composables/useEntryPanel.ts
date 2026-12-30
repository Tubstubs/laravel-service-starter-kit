import { ref } from 'vue';
import type { Ref } from 'vue';

/**
 * The state of one EntryDetailsSheet: which entry is shown and whether the panel is open.
 * `show(entry)` opens it; the entry is kept after closing so the panel fades out with its content.
 */
export function useEntryPanel<T>(): {
    open: Ref<boolean>;
    entry: Ref<T | null>;
    show: (entry: T) => void;
} {
    const open = ref(false);
    const entry = ref(null) as Ref<T | null>;

    function show(next: T): void {
        entry.value = next;
        open.value = true;
    }

    return { open, entry, show };
}
