<script setup lang="ts">
import type { DetailItem } from '@/types/ui';

// Label and value pairs on a record page, as a real description list (<dl>).
// An empty value says so in words instead of leaving a blank.
defineProps<{
    items: DetailItem[];
    /** Shown for an empty value. */
    emptyText?: string;
}>();

defineSlots<{
    /** Custom content for one value: <template #value="{ item }">. */
    value?(props: { item: DetailItem; index: number }): unknown;
}>();
</script>

<template>
    <dl
        class="grid gap-x-8 gap-y-4 sm:grid-cols-[minmax(8rem,max-content)_1fr]"
    >
        <div
            v-for="(item, index) in items"
            :key="item.label"
            class="flex flex-col gap-1"
            :class="item.phoneOnly ? 'sm:hidden' : 'sm:contents'"
        >
            <dt class="text-sm text-muted-foreground">{{ item.label }}</dt>
            <dd class="text-sm whitespace-pre-line">
                <slot name="value" :item="item" :index="index">
                    <template
                        v-if="
                            item.value !== null &&
                            item.value !== undefined &&
                            item.value !== ''
                        "
                    >
                        {{ item.value }}
                    </template>
                    <span v-else class="text-muted-foreground">
                        {{ emptyText ?? 'Not set' }}
                    </span>
                </slot>
            </dd>
        </div>
    </dl>
</template>
