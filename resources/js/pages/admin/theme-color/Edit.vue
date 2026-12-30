<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import PageHeader from '@/components/shared/PageHeader.vue';
import ThemeColorPicker from '@/components/ThemeColorPicker.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { edit } from '@/routes/admin/theme-color';
import type { BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Theme color', href: edit() }];
</script>

<template>
    <Head title="Theme color" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex max-w-4xl flex-col gap-10">
            <PageHeader title="Theme color" />

            <ThemeColorPicker />
        </div>
    </AppLayout>
</template>
