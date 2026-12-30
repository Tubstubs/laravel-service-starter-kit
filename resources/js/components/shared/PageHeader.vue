<script setup lang="ts">
// The title block at the top of a page: the page's one h1, an optional
// description and an actions slot (one main action per area).
defineProps<{
    title: string;
    description?: string;
    /** Keep the actions beside the title on phones too. */
    keepActionsBeside?: boolean;
    /** A smaller title on phones, for a long reference number. */
    compact?: boolean;
}>();
</script>

<template>
    <header
        class="flex gap-4 sm:flex-row sm:items-end sm:justify-between"
        :class="keepActionsBeside ? 'items-center justify-between' : 'flex-col'"
    >
        <div class="flex max-w-2xl min-w-0 flex-col gap-2">
            <div
                class="flex flex-wrap items-center"
                :class="compact ? 'gap-x-3 gap-y-1 sm:gap-3' : 'gap-3'"
            >
                <h1
                    class="font-bold tracking-tight"
                    :class="compact ? 'text-2xl sm:text-3xl' : 'text-3xl'"
                >
                    {{ title }}
                </h1>
                <!-- A status pill or another real state beside the title. -->
                <slot name="status" />
            </div>
            <p
                v-if="description || $slots.description"
                class="text-muted-foreground"
            >
                <slot name="description">{{ description }}</slot>
            </p>
            <slot />
        </div>
        <div
            v-if="$slots.actions"
            class="flex shrink-0 flex-wrap items-center gap-2"
        >
            <slot name="actions" />
        </div>
    </header>
</template>
