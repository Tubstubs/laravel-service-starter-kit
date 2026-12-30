import type { InertiaLinkProps } from '@inertiajs/vue3';
import type { LucideIcon } from 'lucide-vue-next';

export type BreadcrumbItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
};

/** A sidebar page as the server shares it: only pages this person may open. */
export type SidebarPage = {
    key: string;
    title: string;
    url: string;
    section: 'menu' | 'settings';
    /** The settings link this page is a tab of; null for a main menu page. */
    group: string | null;
    group_title: string | null;
    /** The label on the page's tab. */
    tab: string;
};

export type NavItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon?: LucideIcon;
    isActive?: boolean;
    /** Sub-menu entries. */
    items?: NavItem[];
    /** Load the page when the pointer rests on the link. Only for pages with no personal records. */
    prefetch?: boolean;
};
