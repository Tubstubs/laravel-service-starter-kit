<script setup lang="ts">
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
import ConfirmDialog from '@/components/shared/ConfirmDialog.vue';
import { Toaster } from '@/components/ui/sonner';
import { cn } from '@/lib/utils';
import type { BreadcrumbItem } from '@/types';
import type { PageWidth } from '@/types/ui';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
    /** "wide" for tables, lists and dashboards; "narrow" for forms and settings. */
    width?: PageWidth;
};

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
    width: 'wide',
});
</script>

<template>
    <AppShell variant="sidebar">
        <AppSidebar />
        <AppContent variant="sidebar" class="overflow-x-hidden">
            <AppSidebarHeader :breadcrumbs="breadcrumbs" />
            <div class="flex flex-1 animate-page-in flex-col">
                <!-- The top bar stays full width; the page sits in a centred column. -->
                <div
                    :class="
                        cn(
                            'mx-auto flex w-full flex-1 flex-col',
                            width === 'narrow' ? 'max-w-4xl' : 'max-w-7xl',
                        )
                    "
                >
                    <slot />
                </div>
            </div>
        </AppContent>
        <Toaster />
        <ConfirmDialog />
    </AppShell>
</template>
