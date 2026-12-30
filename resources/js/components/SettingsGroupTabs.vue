<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import PillTabs from '@/components/shared/PillTabs.vue';
import { useNavItems } from '@/composables/useNavItems';
import { edit as editAppearance } from '@/routes/appearance';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import type { NavItem } from '@/types';

// The top of every settings page: the group's name and one tab per page in it that this person
// may open. Groups and tabs come from the same list as the sidebar (useNavItems), so the two
// cannot disagree. My Settings (the person's own pages) uses the same row. The group's name is
// only the row's accessible label, never repeated on the page. A person with a single tab, or a
// page outside any group (the dashboard), gets no row; AppSidebarLayout puts this
// inside the one settings frame.
const { currentGroup } = useNavItems();
const page = usePage();

const mySettings: { title: string; tabs: NavItem[] } = {
    title: 'My Settings',
    tabs: [
        { title: 'Profile', href: editProfile() },
        { title: 'Security', href: editSecurity() },
        { title: 'Appearance', href: editAppearance() },
    ],
};

const current = computed(() =>
    page.url.startsWith('/settings/') ? mySettings : currentGroup.value,
);
</script>

<template>
    <PillTabs
        v-if="current && current.tabs.length > 1"
        :label="current.title"
        :links="current.tabs"
        match-parent
    />
</template>
