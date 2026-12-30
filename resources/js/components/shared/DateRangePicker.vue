<script setup lang="ts">
import { useMediaQuery } from '@vueuse/core';
import { CalendarIcon } from 'lucide-vue-next';
import type { DateRange } from 'reka-ui';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { RangeCalendar } from '@/components/ui/range-calendar';
import { formatIsoRange, fromIso, monthPresets, toIso } from '@/lib/dates';
import type { IsoDateRange } from '@/lib/dates';
import { fieldTrigger } from '@/lib/field';

// A from–to range kept as ISO strings, with quick picks for this month and last month.
defineOptions({ inheritAttrs: false });

withDefaults(defineProps<{ placeholder?: string; disabled?: boolean }>(), {
    placeholder: 'Any Date',
    disabled: false,
});

const model = defineModel<IsoDateRange>({
    default: () => ({ start: null, end: null }),
});

const open = ref(false);
const presets = monthPresets();
// Two months side by side need more room than a phone has.
const wide = useMediaQuery('(min-width: 640px)');

const calendarValue = computed<DateRange>(() => ({
    start: fromIso(model.value.start),
    end: fromIso(model.value.end),
}));

const label = computed(() => formatIsoRange(model.value));

function pick(value: DateRange): void {
    model.value = { start: toIso(value.start), end: toIso(value.end) };

    // Close once both ends are picked; the first click only sets the start.
    if (value.start && value.end) {
        open.value = false;
    }
}

function choose(range: IsoDateRange): void {
    model.value = range;
    open.value = false;
}
</script>

<template>
    <Popover v-model:open="open">
        <PopoverTrigger as-child>
            <Button
                v-bind="$attrs"
                variant="outline"
                :class="fieldTrigger"
                class="justify-start font-normal"
                :disabled="disabled"
            >
                <CalendarIcon class="opacity-60" />
                <span :class="label ? '' : 'text-muted-foreground'">
                    {{ label || placeholder }}
                </span>
            </Button>
        </PopoverTrigger>
        <PopoverContent
            class="flex w-auto flex-col p-0 sm:flex-row"
            align="start"
        >
            <div
                class="flex gap-1 border-b p-2 sm:flex-col sm:border-r sm:border-b-0"
            >
                <Button
                    v-for="preset in presets"
                    :key="preset.label"
                    variant="ghost"
                    class="min-h-11 justify-start"
                    @click="choose(preset.range)"
                >
                    {{ preset.label }}
                </Button>
                <Button
                    v-if="model.start || model.end"
                    variant="ghost"
                    class="min-h-11 justify-start"
                    @click="choose({ start: null, end: null })"
                >
                    Any Date
                </Button>
            </div>
            <RangeCalendar
                :model-value="calendarValue"
                :number-of-months="wide ? 2 : 1"
                initial-focus
                @update:model-value="pick"
            />
        </PopoverContent>
    </Popover>
</template>
