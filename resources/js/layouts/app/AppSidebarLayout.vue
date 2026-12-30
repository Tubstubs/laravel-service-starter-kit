<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
import SessionTimeoutDialog from '@/components/SessionTimeoutDialog.vue';
import SettingsGroupTabs from '@/components/SettingsGroupTabs.vue';
import ConfirmDialog from '@/components/shared/ConfirmDialog.vue';
import { Toaster } from '@/components/ui/sonner';
import { useNavItems } from '@/composables/useNavItems';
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

// Every settings page (the groups and My Settings) sits in one frame: same width, padding,
// title block and gap to the content. Pages inside it set none of these themselves.
const { currentGroup } = useNavItems();
const page = usePage();
const framed = computed(
    () => currentGroup.value !== null || page.url.startsWith('/settings/'),
);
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
                            width === 'narrow' && !framed
                                ? 'max-w-4xl'
                                : 'max-w-7xl',
                        )
                    "
                >
                    <div v-if="framed" class="flex flex-col gap-6 p-8">
                        <SettingsGroupTabs />
                        <slot />
                    </div>
                    <slot v-else />
                </div>
            </div>
        </AppContent>
        <Toaster />
        <ConfirmDialog />
        <SessionTimeoutDialog />
    </AppShell>
</template>
