import { usePage } from '@inertiajs/vue3';
import {
    History,
    LayoutGrid,
    LockKeyhole,
    Palette,
    ShieldCheck,
    SlidersHorizontal,
    Tags,
    Users,
    UsersRound,
} from 'lucide-vue-next';
import type { LucideIcon } from 'lucide-vue-next';
import { computed } from 'vue';
import type { ComputedRef } from 'vue';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import type { NavItem, SidebarPage } from '@/types';

// The pages and who may open them come from the server (app/Enums/NavPage.php), already limited
// to this person. Only the icons live here.
const groupIcons: Record<string, LucideIcon> = {
    'people-access': UsersRound,
    system: SlidersHorizontal,
};

const icons: Record<string, LucideIcon> = {
    overview: LayoutGrid,
    categories: Tags,
    users: Users,
    roles: ShieldCheck,
    'audit-trail': History,
    'security-settings': LockKeyhole,
    'theme-color': Palette,
};

// Settings pages that hold no personal records and whose GET writes nothing, so loading them early
// is safe. Pages that list people load only when opened.
const prefetchable = new Set(['roles', 'security-settings', 'theme-color']);

function toItem(page: SidebarPage): NavItem {
    return { title: page.title, href: page.url, icon: icons[page.key] };
}

export type SettingsGroup = {
    key: string;
    title: string;
    /** One tab per page the person may open, in order. */
    tabs: NavItem[];
};

/**
 * The settings groups for the signed-in user, built once from the shared page list. A group is
 * there only if at least one of its tabs may be opened; its link goes to the first tab.
 */
export function settingsGroupsOf(pages: SidebarPage[]): SettingsGroup[] {
    const groups: SettingsGroup[] = [];

    for (const item of pages) {
        if (item.group === null) {
            continue;
        }

        let group = groups.find((entry) => entry.key === item.group);

        if (!group) {
            group = {
                key: item.group,
                title: item.group_title ?? item.group,
                tabs: [],
            };
            groups.push(group);
        }

        group.tabs.push({
            title: item.tab,
            href: item.url,
            prefetch: prefetchable.has(item.key),
        });
    }

    return groups;
}

/** The sidebar's groups for the signed-in user: each one is empty when nothing in it is allowed. */
export function useNavItems(): {
    main: ComputedRef<NavItem[]>;
    settings: ComputedRef<NavItem[]>;
    currentGroup: ComputedRef<SettingsGroup | null>;
} {
    const page = usePage();
    const { isCurrentOrParentUrl } = useCurrentUrl();

    const inSection = (section: SidebarPage['section']): NavItem[] =>
        page.props.nav.filter((item) => item.section === section).map(toItem);

    const groups = computed(() => settingsGroupsOf(page.props.nav));

    // The group whose tab is the current page, or one of the tab's sub-pages (an audit trail entry).
    const currentGroup = computed(
        () =>
            groups.value.find((group) =>
                group.tabs.some((tab) => isCurrentOrParentUrl(tab.href)),
            ) ?? null,
    );

    const main = computed(() => inSection('menu'));

    const settings = computed((): NavItem[] =>
        groups.value.map((group) => ({
            title: group.title,
            href: group.tabs[0].href,
            prefetch: group.tabs[0].prefetch,
            icon: groupIcons[group.key],
            isActive: currentGroup.value?.key === group.key,
        })),
    );

    return { main, settings, currentGroup };
}
