<script setup lang="ts">
import { useMediaQuery } from '@vueuse/core';
import { Search, SlidersHorizontal, X } from 'lucide-vue-next';
import { computed, nextTick, ref } from 'vue';
import { cardsBelowClasses } from '@/components/shared/data-table/cardsBelow';
import type { CardsBelow } from '@/components/shared/data-table/cardsBelow';
import DataTableDateFilter from '@/components/shared/data-table/DataTableDateFilter.vue';
import DataTableFacetedFilter from '@/components/shared/data-table/DataTableFacetedFilter.vue';
import DataTableFilterSheet from '@/components/shared/data-table/DataTableFilterSheet.vue';
import DataTableViewOptions from '@/components/shared/data-table/DataTableViewOptions.vue';
import {
    facetSummary,
    rangeSummary,
} from '@/components/shared/data-table/filterSummary';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { SheetTrigger } from '@/components/ui/sheet';
import type { Option } from '@/lib/displayOptions';
import { fieldTrigger } from '@/lib/field';
import type { TableFacets } from '@/types/table';

// Search, filters, a Reset link and the column picker above a data table. Filters apply at once;
// there is no Apply button. On a phone the filters fold into one button that opens a sheet, and
// the picked ones show as removable chips under the search.
const props = defineProps<{
    searchLabel: string;
    filters: {
        name: string;
        label: string;
        type: 'faceted' | 'dateRange';
        options: Option<string>[];
    }[];
    values: Record<string, string>;
    facets?: TableFacets;
    hasFilters: boolean;
    hideable: { id: string; label: string; visible: boolean }[];
    /** How many rows match now, for the phone sheet's "Show N Results". */
    total?: number;
    /** Where the table replaces the phone cards: the columns menu only matters from there. */
    cardsBelow?: CardsBelow;
}>();

const search = defineModel<string>('search', { required: true });

const emit = defineEmits<{
    filter: [name: string, value: string | null];
    reset: [];
    clearFilters: [];
    toggleColumn: [id: string, visible: boolean];
}>();

const sheetOpen = ref(false);

// Next to the Filters button the field is narrow, so its hint is one word; the label stays its name.
const wide = useMediaQuery('(min-width: 640px)');
const hint = computed(() =>
    wide.value || props.filters.length === 0 ? props.searchLabel : 'Search',
);
const filtersButton = ref<InstanceType<typeof SheetTrigger> | null>(null);

// One chip per filter that has a value: "Role: Staff".
const chips = computed(() =>
    props.filters.flatMap((filter) => {
        const value = props.values[filter.name];
        const summary =
            filter.type === 'dateRange'
                ? rangeSummary(value)
                : facetSummary(filter.options, value);

        return summary
            ? [{ name: filter.name, text: `${filter.label}: ${summary}` }]
            : [];
    }),
);

function removeChip(name: string): void {
    emit('filter', name, null);
    void nextTick(() => {
        (filtersButton.value?.$el as HTMLElement | undefined)?.focus();
    });
}
</script>

<template>
    <div class="flex flex-wrap items-center gap-x-2 gap-y-3">
        <div class="relative min-w-0 flex-1 basis-28 sm:w-96 sm:flex-none">
            <Search
                class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                aria-hidden="true"
            />
            <Input
                v-model="search"
                type="search"
                class="min-h-11 pl-9"
                :aria-label="searchLabel"
                :placeholder="hint"
                data-test="table-search"
            />
        </div>

        <DataTableFilterSheet
            v-if="filters.length > 0"
            v-model:open="sheetOpen"
            :filters="filters"
            :values="values"
            :facets="facets"
            :total="total"
            :active-count="chips.length"
            @filter="(name, value) => emit('filter', name, value)"
            @clear="emit('clearFilters')"
        >
            <SheetTrigger as-child>
                <Button
                    ref="filtersButton"
                    variant="outline"
                    class="min-h-11 shrink-0 sm:hidden"
                    :class="fieldTrigger"
                    :aria-label="
                        chips.length > 0
                            ? `Filters, ${chips.length} active`
                            : 'Filters'
                    "
                    data-test="table-filters"
                >
                    <SlidersHorizontal />
                    Filters
                    <span
                        v-if="chips.length > 0"
                        class="min-w-5 rounded-full bg-primary px-1.5 text-xs leading-5 text-primary-foreground tabular-nums"
                        aria-hidden="true"
                    >
                        {{ chips.length }}
                    </span>
                </Button>
            </SheetTrigger>
        </DataTableFilterSheet>

        <ul
            v-if="chips.length > 0"
            class="-mb-1 flex w-full gap-2 overflow-x-auto pb-1 max-sm:order-2 sm:hidden"
            aria-label="Active filters"
        >
            <li v-for="chip in chips" :key="chip.name" class="shrink-0">
                <Button
                    variant="outline"
                    class="min-h-11 font-normal"
                    :class="fieldTrigger"
                    :aria-label="`Remove filter ${chip.text}`"
                    @click="removeChip(chip.name)"
                >
                    {{ chip.text }}
                    <X class="opacity-60" />
                </Button>
            </li>
        </ul>

        <div class="hidden flex-wrap items-center gap-2 sm:flex">
            <template v-for="filter in filters" :key="filter.name">
                <DataTableFacetedFilter
                    v-if="filter.type === 'faceted'"
                    :name="filter.name"
                    :label="filter.label"
                    :options="filter.options"
                    :counts="facets?.[filter.name]"
                    :value="values[filter.name]"
                    @change="emit('filter', filter.name, $event)"
                />
                <DataTableDateFilter
                    v-else
                    :name="filter.name"
                    :label="filter.label"
                    :value="values[filter.name]"
                    @change="emit('filter', filter.name, $event)"
                />
            </template>

            <Button
                v-if="hasFilters"
                variant="link"
                class="min-h-11 px-2"
                @click="emit('reset')"
            >
                Reset
            </Button>
        </div>

        <!-- Page-specific controls (a month picker) get their own row on phones. -->
        <div
            v-if="$slots.actions"
            class="flex items-center gap-2 max-sm:order-3 sm:ml-auto"
        >
            <slot name="actions" />
        </div>
        <!-- The export stays beside Search and Filters on phones, as an icon. -->
        <div
            v-if="$slots.export"
            class="flex items-center max-sm:order-1"
            :class="$slots.actions ? '' : 'sm:ml-auto'"
        >
            <slot name="export" />
        </div>
        <DataTableViewOptions
            v-if="hideable.length > 0"
            :class="[
                cardsBelowClasses(cardsBelow ?? 'sm').inline,
                $slots.actions || $slots.export ? '' : 'sm:ml-auto',
            ]"
            :columns="hideable"
            @toggle="(id, visible) => emit('toggleColumn', id, visible)"
        />
    </div>
</template>
