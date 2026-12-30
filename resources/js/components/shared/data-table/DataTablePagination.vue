<script setup lang="ts">
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import {
    NativeSelect,
    NativeSelectOption,
} from '@/components/ui/native-select';
import { PER_PAGE_OPTIONS } from '@/composables/useServerTable';

// "1–25 of 340", rows per page, page numbers with gaps, previous and next.
const props = defineProps<{
    page: number;
    lastPage: number;
    perPage: number;
    from: number | null;
    to: number | null;
    total: number;
}>();

const emit = defineEmits<{
    page: [page: number];
    perPage: [perPage: number];
}>();

const numberFormat = new Intl.NumberFormat('en-PH');

// The first, the last, and the pages around this one; null marks a gap.
const pages = computed<(number | null)[]>(() => {
    const shown = new Set(
        [1, props.lastPage, props.page - 1, props.page, props.page + 1].filter(
            (page) => page >= 1 && page <= props.lastPage,
        ),
    );
    const sorted = [...shown].sort((a, b) => a - b);
    const result: (number | null)[] = [];

    sorted.forEach((page, index) => {
        const previous = sorted[index - 1];

        if (previous !== undefined && page - previous === 2) {
            result.push(previous + 1);
        } else if (previous !== undefined && page - previous > 2) {
            result.push(null);
        }

        result.push(page);
    });

    return result;
});
</script>

<template>
    <div
        class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
    >
        <div class="flex items-center gap-4 text-sm text-muted-foreground">
            <p>
                {{ numberFormat.format(from ?? 0) }}–{{
                    numberFormat.format(to ?? 0)
                }}
                of {{ numberFormat.format(total) }}
            </p>
            <label class="flex items-center gap-2">
                Rows per Page
                <NativeSelect
                    class="min-h-11 w-20"
                    :model-value="String(perPage)"
                    @update:model-value="emit('perPage', Number($event))"
                >
                    <NativeSelectOption
                        v-for="option in PER_PAGE_OPTIONS"
                        :key="option"
                        :value="String(option)"
                    >
                        {{ option }}
                    </NativeSelectOption>
                </NativeSelect>
            </label>
        </div>

        <nav
            v-if="lastPage > 1"
            aria-label="Pages"
            class="flex flex-wrap items-center gap-1"
        >
            <Button
                variant="ghost"
                class="min-h-11"
                :disabled="page <= 1"
                @click="emit('page', page - 1)"
            >
                <ChevronLeft />
                Previous
            </Button>
            <template v-for="(item, index) in pages" :key="index">
                <span
                    v-if="item === null"
                    class="px-2 text-muted-foreground"
                    aria-hidden="true"
                    >…</span
                >
                <Button
                    v-else
                    :variant="item === page ? 'outline' : 'ghost'"
                    class="size-11"
                    :aria-current="item === page ? 'page' : undefined"
                    :aria-label="`Page ${item}`"
                    @click="item !== page && emit('page', item)"
                >
                    {{ item }}
                </Button>
            </template>
            <Button
                variant="ghost"
                class="min-h-11"
                :disabled="page >= lastPage"
                @click="emit('page', page + 1)"
            >
                Next
                <ChevronRight />
            </Button>
        </nav>
    </div>
</template>
