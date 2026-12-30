<script setup lang="ts">
import { pickedValues } from '@/components/shared/data-table/filterSummary';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import type { Option } from '@/lib/displayOptions';

// A faceted filter's values as checkboxes, each with how many rows it would show (from the
// server). Used in the desktop popover and in the phone filter sheet.
const props = defineProps<{
    name: string;
    label: string;
    options: Option<string>[];
    counts?: Record<string, number>;
    /** The filter's value in the address: "open,pending". */
    value?: string;
}>();

const emit = defineEmits<{ change: [value: string | null] }>();

function toggle(value: string, on: boolean | 'indeterminate'): void {
    const next = pickedValues(props.value);

    if (on === true) {
        next.add(value);
    } else {
        next.delete(value);
    }

    // Keep the order of the options, so the address doesn't change with click order.
    const ordered = props.options
        .map((option) => option.value)
        .filter((option) => next.has(option));

    emit('change', ordered.length > 0 ? ordered.join(',') : null);
}
</script>

<template>
    <fieldset>
        <legend class="sr-only">{{ label }}</legend>
        <div
            v-for="option in options"
            :key="option.value"
            class="flex min-h-11 items-center gap-3 rounded-sm px-2 hover:bg-accent"
        >
            <Checkbox
                :id="`filter-${name}-${option.value}`"
                :model-value="pickedValues(value).has(option.value)"
                @update:model-value="toggle(option.value, $event)"
            />
            <Label
                :for="`filter-${name}-${option.value}`"
                class="flex flex-1 cursor-pointer items-center justify-between py-3 font-normal"
            >
                {{ option.label }}
                <span
                    v-if="counts"
                    class="text-xs text-muted-foreground tabular-nums"
                >
                    {{ counts[option.value] ?? 0 }}
                </span>
            </Label>
        </div>
    </fieldset>
</template>
