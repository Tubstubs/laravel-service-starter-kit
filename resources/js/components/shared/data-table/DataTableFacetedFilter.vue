<script setup lang="ts">
import { ChevronDown } from 'lucide-vue-next';
import { computed } from 'vue';
import DataTableFilterChecklist from '@/components/shared/data-table/DataTableFilterChecklist.vue';
import { facetSummary } from '@/components/shared/data-table/filterSummary';
import { Button } from '@/components/ui/button';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { Separator } from '@/components/ui/separator';
import type { Option } from '@/lib/displayOptions';
import { fieldTrigger } from '@/lib/field';

// A filter's values in a popover. The button says what is picked, in words, not only a count.
const props = defineProps<{
    name: string;
    label: string;
    options: Option<string>[];
    counts?: Record<string, number>;
    /** The filter's value in the address: "open,pending". */
    value?: string;
}>();

const emit = defineEmits<{ change: [value: string | null] }>();

const summary = computed(() => facetSummary(props.options, props.value));
</script>

<template>
    <Popover>
        <PopoverTrigger as-child>
            <Button
                variant="outline"
                class="min-h-11 border-dashed"
                :class="[fieldTrigger, summary ? 'border-solid' : '']"
                :data-test="`filter-${name}`"
            >
                {{ label }}
                <template v-if="summary">
                    <Separator orientation="vertical" class="mx-1 h-4" />
                    <span class="font-normal">{{ summary }}</span>
                </template>
                <ChevronDown class="opacity-50" />
            </Button>
        </PopoverTrigger>
        <PopoverContent class="w-64 p-1" align="start">
            <DataTableFilterChecklist
                :name="name"
                :label="label"
                :options="options"
                :counts="counts"
                :value="value"
                @change="emit('change', $event)"
            />
            <template v-if="summary">
                <Separator class="my-1" />
                <Button
                    variant="ghost"
                    class="min-h-11 w-full"
                    @click="emit('change', null)"
                >
                    Clear {{ label.toLowerCase() }}
                </Button>
            </template>
        </PopoverContent>
    </Popover>
</template>
