<script setup lang="ts">
import { useId } from 'vue';

// One titled group of fields on a form.
defineProps<{ title: string }>();

const titleId = useId();
</script>

<template>
    <section class="flex flex-col gap-4" :aria-labelledby="titleId">
        <h2 :id="titleId" class="text-base font-semibold">{{ title }}</h2>
        <div
            class="grid items-start gap-6 rounded-lg border bg-card p-6 sm:grid-cols-2"
        >
            <slot />
        </div>
    </section>
</template>
