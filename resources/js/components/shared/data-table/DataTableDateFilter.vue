<script setup lang="ts">
import { ref, watch } from 'vue';
import { readRange as read } from '@/components/shared/data-table/filterSummary';
import DateRangePicker from '@/components/shared/DateRangePicker.vue';
import type { IsoDateRange } from '@/lib/dates';

// A date range filter. In the address it reads 2026-12-01..2026-12-15; either end may be open.
const props = defineProps<{
    name: string;
    label: string;
    value?: string;
    /** What the empty picker says; the filter's label by default. */
    placeholder?: string;
}>();

const emit = defineEmits<{ change: [value: string | null] }>();

// The picked range, including a start picked a moment ago whose end isn't picked yet.
const draft = ref<IsoDateRange>(read(props.value));

watch(
    () => props.value,
    (value) => {
        draft.value = read(value);
    },
);

function change(next: IsoDateRange): void {
    draft.value = next;

    if (!next.start && !next.end) {
        emit('change', null);

        return;
    }

    // Wait for the end while only the start is picked: the calendar is still open.
    if (next.start && !next.end) {
        return;
    }

    emit('change', `${next.start ?? ''}..${next.end ?? ''}`);
}
</script>

<template>
    <DateRangePicker
        class="min-h-11"
        :model-value="draft"
        :placeholder="placeholder ?? label"
        :data-test="`filter-${name}`"
        @update:model-value="change"
    />
</template>
