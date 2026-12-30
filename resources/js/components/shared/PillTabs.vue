<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { TabsList, TabsTrigger } from '@/components/ui/tabs';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { cn, toUrl } from '@/lib/utils';
import type { NavItem } from '@/types';

// The one tab row for the whole app: pill tabs, no underline and no box around the row.
// The selected tab is a raised surface-colored pill with text in the theme color. It also has a
// border, so it never depends on the shadow alone (high contrast and forced colors drop shadows).
// The row scrolls sideways on narrow screens.
//
// Two uses, one look:
// - `links`: tabs that are separate pages (My Settings). Rendered as a nav of links; the current
//   page gets aria-current="page".
// - `tabs`: panels on one page. Place inside a `<Tabs>`; pair each value with a `<TabsContent>`.
const props = defineProps<{
    label: string;
    links?: NavItem[];
    /** Keep a tab selected on its sub-pages too (an entry's page keeps Audit Trail selected). */
    matchParent?: boolean;
    tabs?: { value: string; label: string }[];
}>();

const { isCurrentUrl, isCurrentOrParentUrl } = useCurrentUrl();

const isCurrent = (href: NavItem['href']): boolean =>
    props.matchParent ? isCurrentOrParentUrl(href) : isCurrentUrl(href);

const base =
    'inline-flex min-h-11 shrink-0 items-center justify-center rounded-full border border-transparent px-4 text-sm font-medium whitespace-nowrap text-muted-foreground transition-colors hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none motion-reduce:transition-none';
const selected =
    'border-border bg-card text-primary shadow-sm forced-colors:border-[CanvasText] forced-colors:underline';

const rowClass = '-mx-1 flex gap-1 overflow-x-auto p-1';
</script>

<template>
    <nav v-if="props.links" :aria-label="props.label">
        <ul :class="rowClass">
            <li v-for="tab in props.links" :key="toUrl(tab.href)">
                <Link
                    :href="tab.href"
                    :prefetch="tab.prefetch === true"
                    :aria-current="isCurrent(tab.href) ? 'page' : undefined"
                    :class="cn(base, isCurrent(tab.href) && selected)"
                >
                    {{ tab.title }}
                </Link>
            </li>
        </ul>
    </nav>

    <TabsList
        v-else
        :aria-label="props.label"
        :class="
            cn(
                rowClass,
                'h-auto w-full justify-start rounded-none bg-transparent',
            )
        "
    >
        <TabsTrigger
            v-for="tab in props.tabs"
            :key="tab.value"
            :value="tab.value"
            :class="
                cn(
                    base,
                    'h-auto flex-none text-muted-foreground dark:text-muted-foreground',
                    'data-[state=active]:border-border data-[state=active]:bg-card data-[state=active]:text-primary data-[state=active]:shadow-sm data-[state=active]:forced-colors:border-[CanvasText] data-[state=active]:forced-colors:underline',
                    'dark:data-[state=active]:border-border dark:data-[state=active]:bg-card dark:data-[state=active]:text-primary',
                )
            "
        >
            {{ tab.label }}
        </TabsTrigger>
    </TabsList>
</template>
