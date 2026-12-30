<script setup lang="ts">
import StatusPill from '@/components/shared/StatusPill.vue';
import type { TimelineEntry } from '@/types/ui';

// A record's status history as an ordered list: each step's status, when, and who.
defineProps<{
    entries: TimelineEntry[];
    /** Says what the list is, for screen readers: "Request history". */
    label: string;
}>();
</script>

<template>
    <ol :aria-label="label" class="flex flex-col">
        <li
            v-for="(entry, index) in entries"
            :key="`${entry.status}-${entry.at}-${index}`"
            class="relative flex gap-4 pb-6 last:pb-0"
        >
            <div class="flex flex-col items-center" aria-hidden="true">
                <span
                    class="mt-1.5 size-2.5 shrink-0 rounded-full border-2 border-primary bg-background"
                />
                <span
                    v-if="index < entries.length - 1"
                    class="mt-1 w-px flex-1 bg-border"
                />
            </div>
            <div class="flex min-w-0 flex-col gap-1">
                <div class="flex flex-wrap items-center gap-2">
                    <StatusPill :label="entry.status" :tone="entry.tone" />
                    <p class="text-sm text-muted-foreground">
                        <time :datetime="entry.datetime">{{ entry.at }}</time>
                        <template v-if="entry.by"> · {{ entry.by }}</template>
                    </p>
                </div>
                <p v-if="entry.note" class="text-sm">{{ entry.note }}</p>
            </div>
        </li>
    </ol>
</template>
