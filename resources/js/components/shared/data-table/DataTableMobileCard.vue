<script setup lang="ts">
// One row as a card on screens under 640px, in fixed lines: the title with the row's status pill, an
// optional main line, and one muted line of details joined by middle dots. The checkbox and the menu
// sit beside the title line. No sideways scrolling.
// A page that gives rows a view page binds rowLink() on it (see DataTable).
defineProps<{ selected?: boolean }>();
</script>

<template>
    <li
        class="flex items-start gap-3 border-b px-4 py-3 transition-colors last:border-b-0 [&.cursor-pointer]:hover:bg-muted/50"
        :class="selected ? 'bg-muted/50' : ''"
    >
        <div v-if="$slots.select" class="flex min-h-11 items-center">
            <slot name="select" />
        </div>
        <div class="flex min-w-0 flex-1 flex-col gap-1 pb-2">
            <!-- The pill drops under the title when the row is too narrow, instead of squeezing it. A title
                 cell's lines after its first are left out: the main and detail lines carry them. -->
            <div
                class="flex min-h-11 flex-wrap items-center justify-between gap-x-3"
            >
                <div
                    class="max-w-full min-w-0 font-semibold [&_a]:inline-flex [&_a]:min-h-11 [&_a]:items-center [&_a]:font-semibold [&_button]:min-h-11 [&_button]:text-left [&_button]:font-semibold [&_button]:whitespace-normal [&>*]:font-semibold [&>*>*:first-child]:font-semibold [&>*>*:not(:first-child)]:hidden"
                >
                    <slot name="title" />
                </div>
                <div
                    v-if="$slots.status"
                    class="shrink-0 text-sm [&>*>*:not(:first-child)]:hidden"
                >
                    <slot name="status" />
                </div>
            </div>
            <p v-if="$slots.main" class="line-clamp-2 text-sm">
                <slot name="main" />
            </p>
            <!-- Each detail brings its own leading dot. The row is pulled left and clipped, so the dot of
                 whatever starts a line is hidden and no line starts or ends with a dangling dot. Two lines
                 at most: whatever wraps past them is cut, so a card never grows. A long item is cut with an ellipsis. -->
            <div
                v-if="$slots.details"
                class="max-h-11 overflow-hidden text-sm text-muted-foreground"
            >
                <div
                    class="-ml-4 flex flex-wrap gap-y-1 [&>*]:relative [&>*]:max-w-full [&>*]:truncate [&>*]:pl-4 [&>*]:before:absolute [&>*]:before:left-0 [&>*]:before:w-4 [&>*]:before:text-center [&>*]:before:content-['·']"
                >
                    <slot name="details" />
                </div>
            </div>
        </div>
        <slot name="actions" />
    </li>
</template>
