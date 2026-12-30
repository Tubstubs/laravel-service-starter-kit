<script setup lang="ts">
import { Skeleton } from '@/components/ui/skeleton';

type Props = {
    rows?: number;
    columns?: number;
    label?: string;
};

withDefaults(defineProps<Props>(), {
    rows: 5,
    columns: 4,
    label: 'Loading',
});

// Vary the bar widths a little so the placeholder reads as text, not a grid.
const widths = ['w-2/3', 'w-1/2', 'w-3/4', 'w-2/5'];
</script>

<template>
    <!-- Appears only if loading takes longer than about 200 ms, so a quick page never flashes it. -->
    <div
        role="status"
        aria-live="polite"
        class="skeleton-delay rounded-lg border bg-card"
    >
        <div aria-hidden="true">
            <div class="flex gap-6 border-b px-4 py-3">
                <Skeleton
                    v-for="column in columns"
                    :key="`head-${column}`"
                    class="h-3 flex-1"
                    :class="column === columns ? 'max-w-24' : ''"
                />
            </div>
            <div
                v-for="row in rows"
                :key="`row-${row}`"
                class="flex items-center gap-6 border-b px-4 py-4 last:border-b-0"
            >
                <div
                    v-for="column in columns"
                    :key="`cell-${row}-${column}`"
                    class="flex-1"
                    :class="
                        column === columns ? 'flex max-w-24 justify-end' : ''
                    "
                >
                    <Skeleton
                        class="h-4"
                        :class="
                            column === columns
                                ? 'h-8 w-full'
                                : widths[(row + column) % widths.length]
                        "
                    />
                </div>
            </div>
        </div>
        <span class="sr-only">{{ label }}</span>
    </div>
</template>
