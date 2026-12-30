<script setup lang="ts">
import AppLayout from '@/layouts/app/AppSidebarLayout.vue';
import type { BreadcrumbItem } from '@/types';
import type { PageWidth } from '@/types/ui';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
    width?: PageWidth;
};

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
    width: 'wide',
});
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs" :width="width">
        <slot />
    </AppLayout>
</template>
