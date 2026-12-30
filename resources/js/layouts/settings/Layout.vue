<script setup lang="ts">
import PageHeader from '@/components/shared/PageHeader.vue';

// My Settings: the title block and the page's sections. The tab row comes from the settings
// frame in AppSidebarLayout.
defineProps<{
    title: string;
    description?: string;
}>();
</script>

<template>
    <div class="flex flex-col gap-6">
        <PageHeader :title="title" :description="description" />

        <section class="max-w-xl space-y-12">
            <slot />
        </section>
    </div>
</template>
