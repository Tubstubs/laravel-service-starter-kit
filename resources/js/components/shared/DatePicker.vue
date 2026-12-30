<script setup lang="ts">
import type { DateValue } from '@internationalized/date';
import { CalendarIcon, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';
import { Calendar } from '@/components/ui/calendar';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { formatIsoDate, fromIso, toIso } from '@/lib/dates';
import { fieldTrigger } from '@/lib/field';

// One date, kept as an ISO string (YYYY-MM-DD) so it goes to the server as is.
// Pass FormField's `field` with v-bind so the label and error reach the button.
defineOptions({ inheritAttrs: false });

type Props = {
    placeholder?: string;
    min?: string;
    max?: string;
    clearable?: boolean;
    /** Month and year dropdowns, for dates years back like a date hired. */
    yearPicker?: boolean;
    disabled?: boolean;
};

const props = withDefaults(defineProps<Props>(), {
    placeholder: 'Pick a date',
    min: undefined,
    max: undefined,
    clearable: false,
    yearPicker: false,
    disabled: false,
});

const model = defineModel<string | null>({ default: null });
const open = ref(false);

const calendarValue = computed(() => fromIso(model.value));

function pick(value: DateValue | undefined): void {
    model.value = toIso(value);
    open.value = false;
}
</script>

<template>
    <div class="flex items-center gap-1">
        <Popover v-model:open="open">
            <PopoverTrigger as-child>
                <Button
                    v-bind="$attrs"
                    variant="outline"
                    :class="fieldTrigger"
                    class="w-full justify-start font-normal"
                    :disabled="disabled"
                >
                    <CalendarIcon class="opacity-60" />
                    <span :class="model ? '' : 'text-muted-foreground'">
                        {{ model ? formatIsoDate(model) : placeholder }}
                    </span>
                </Button>
            </PopoverTrigger>
            <PopoverContent class="w-auto p-0" align="start">
                <Calendar
                    :model-value="calendarValue"
                    :min-value="fromIso(props.min)"
                    :max-value="fromIso(props.max)"
                    :default-placeholder="calendarValue"
                    :layout="yearPicker ? 'month-and-year' : undefined"
                    initial-focus
                    @update:model-value="pick"
                />
            </PopoverContent>
        </Popover>
        <Button
            v-if="clearable && model"
            variant="ghost"
            size="icon"
            class="size-11 shrink-0"
            aria-label="Clear the date"
            @click="model = null"
        >
            <X />
        </Button>
    </div>
</template>
