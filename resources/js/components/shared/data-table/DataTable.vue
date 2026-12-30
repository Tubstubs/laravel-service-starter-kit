<script setup lang="ts" generic="TData extends TableRow">
import { usePage } from '@inertiajs/vue3';
import { FlexRender, functionalUpdate, useTable } from '@tanstack/vue-table';
import type {
    Cell,
    Column,
    ColumnVisibilityState,
    PaginationState,
    Row,
    RowSelectionState,
    SortingState,
    Updater,
} from '@tanstack/vue-table';
import { useLocalStorage } from '@vueuse/core';
import { computed, mergeProps, ref, watch } from 'vue';
import { cardsBelowClasses } from '@/components/shared/data-table/cardsBelow';
import type { CardsBelow } from '@/components/shared/data-table/cardsBelow';
import DataTableBulkBar from '@/components/shared/data-table/DataTableBulkBar.vue';
import DataTableColumnHeader from '@/components/shared/data-table/DataTableColumnHeader.vue';
import DataTableExport from '@/components/shared/data-table/DataTableExport.vue';
import DataTableMobileCard from '@/components/shared/data-table/DataTableMobileCard.vue';
import DataTablePagination from '@/components/shared/data-table/DataTablePagination.vue';
import DataTableRowActions from '@/components/shared/data-table/DataTableRowActions.vue';
import DataTableToolbar from '@/components/shared/data-table/DataTableToolbar.vue';
import { dataTableFeatures } from '@/components/shared/data-table/features';
import type {
    DataTableColumn,
    DataTableFeatures,
} from '@/components/shared/data-table/features';
import EmptyState from '@/components/shared/EmptyState.vue';
import StatusPill from '@/components/shared/StatusPill.vue';
import TableSkeleton from '@/components/skeletons/TableSkeleton.vue';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Table,
    TableBody,
    TableCaption,
    TableCell,
    TableHead,
    TableHeader,
    TableRow as TableRowElement,
} from '@/components/ui/table';
import { useLoadFailure } from '@/composables/useLoadFailure';
import { useRestoreScrollWhenLoaded } from '@/composables/useRestoreScrollWhenLoaded';
import { rowLink } from '@/composables/useRowLink';
import type { RowHref } from '@/composables/useRowLink';
import { useServerTable } from '@/composables/useServerTable';
import { tint } from '@/lib/tint';
import type {
    ExportUrl,
    Paginated,
    TableFacets,
    TableFilterOptions,
    TableRow,
} from '@/types/table';
import type { StatusTone } from '@/types/ui';

/**
 * A list whose search, filters, sort and paging run on the server (TableQueryService).
 * The page gives it `rows` (a deferred, paginated prop) and `facets`; the state lives in
 * the address bar. Rows are cards on small screens.
 */
const props = withDefaults(
    defineProps<{
        /** Names the table, for the columns each person hides on their device. */
        tableKey: string;
        /** Says what the table lists, for screen readers. */
        caption: string;
        columns: DataTableColumn<TData>[];
        rows?: Paginated<TData>;
        facets?: TableFacets;
        filterOptions?: TableFilterOptions;
        searchLabel?: string;
        defaultSort?: string;
        selectable?: boolean;
        /** The row's name in words: "Select Ana Reyes", "Actions for Ana Reyes". */
        rowName: (row: TData) => string;
        /** Whether this row has any row action; hides its empty menu. Every row by default. */
        rowHasActions?: (row: TData) => boolean;
        /** The row's background color; say what it means in a cell too. */
        rowColor?: (row: TData) => string | null;
        /**
         * The page the entry's main-cell link already opens, when the user may open it: the whole
         * row then opens it too (it only navigates, it saves nothing). Leave it out (or return
         * null) and the row gets no hover highlight. Never an edit dialog or an action. Keep the
         * real link in the main cell as well.
         */
        rowHref?: (row: TData) => RowHref | null | undefined;
        /**
         * For a list with no page of its own: a click on the row calls this, usually to open the
         * entry's read-only side panel (EntryDetailsSheet). Use rowHref when there is a page.
         */
        rowOpen?: (row: TData) => void;
        /** The page props to reload when the state changes. */
        only?: string[];
        emptyTitle?: string;
        emptyDescription?: string;
        /** Where the list's files come from; leave it out for a list that can't be exported. */
        exportUrl?: ExportUrl;
        /**
         * The screen width from which the table replaces the phone cards. Phones by default; a list
         * too wide for tablets keeps its cards up to a larger width.
         */
        cardsBelow?: CardsBelow;
    }>(),
    {
        rows: undefined,
        facets: undefined,
        filterOptions: () => ({}),
        searchLabel: 'Search',
        defaultSort: '',
        selectable: false,
        rowHasActions: () => true,
        rowColor: () => null,
        rowHref: undefined,
        rowOpen: undefined,
        only: () => ['rows', 'facets'],
        emptyTitle: undefined,
        emptyDescription: undefined,
        cardsBelow: 'sm',
        exportUrl: undefined,
    },
);

/** The row's color and, when it opens something, its click. */
function rowAttributes(row: TData): Record<string, unknown> {
    return mergeProps(
        tint(props.rowColor(row)) ?? {},
        rowLink(
            props.rowOpen ? () => props.rowOpen?.(row) : props.rowHref?.(row),
        ),
    );
}

const slots = defineSlots<{
    'row-actions'?(props: { row: TData }): unknown;
    'bulk-actions'?(props: { ids: string[]; clear: () => void }): unknown;
    'toolbar-actions'?(): unknown;
    'empty-action'?(): unknown;
}>();

const page = usePage();
const { failed: loadFailed, retry: retryLoad } = useLoadFailure();
useRestoreScrollWhenLoaded(() => props.rows !== undefined);
const server = useServerTable({
    only: props.only,
    defaultSort: props.defaultSort,
});

const rowSelection = ref<RowSelectionState>({});
const columnVisibility = useLocalStorage<ColumnVisibilityState>(
    `app.table.${props.tableKey}.columns`,
    {},
);

function clearSelection(): void {
    rowSelection.value = {};
}

// New rows (another page, filter or sort) start with nothing picked.
watch(() => props.rows, clearSelection);

const allColumns = computed<DataTableColumn<TData>[]>(() => [
    ...(props.selectable
        ? [
              {
                  id: 'select',
                  enableSorting: false,
                  enableHiding: false,
                  meta: { label: 'Select', mobile: 'hidden' as const },
              },
          ]
        : []),
    ...props.columns.map((column) => ({
        ...column,
        enableSorting: column.enableSorting ?? false,
        enableHiding: column.meta?.canHide ?? true,
    })),
    ...(slots['row-actions']
        ? [
              {
                  id: 'actions',
                  enableSorting: false,
                  enableHiding: false,
                  meta: { label: 'Actions', mobile: 'hidden' as const },
              },
          ]
        : []),
]);

const table = useTable<DataTableFeatures, TData>({
    features: dataTableFeatures,
    columns: allColumns,
    data: computed(() => props.rows?.data ?? []),
    getRowId: (row: TData) => String(row.id),
    manualPagination: true,
    manualSorting: true,
    enableMultiSort: true,
    enableRowSelection: props.selectable,
    rowCount: computed(() => props.rows?.total ?? 0),
    state: computed(() => ({
        sorting: server.sorting.value,
        rowSelection: rowSelection.value,
        columnVisibility: columnVisibility.value,
        pagination: {
            pageIndex: server.page.value - 1,
            pageSize: server.perPage.value,
        },
    })),
    onSortingChange: (updater: Updater<SortingState>) => {
        server.setSorting(functionalUpdate(updater, server.sorting.value));
    },
    onRowSelectionChange: (updater: Updater<RowSelectionState>) => {
        rowSelection.value = functionalUpdate(updater, rowSelection.value);
    },
    onColumnVisibilityChange: (updater: Updater<ColumnVisibilityState>) => {
        columnVisibility.value = functionalUpdate(
            updater,
            columnVisibility.value,
        );
    },
    onPaginationChange: (updater: Updater<PaginationState>) => {
        const next = functionalUpdate(updater, {
            pageIndex: server.page.value - 1,
            pageSize: server.perPage.value,
        });
        server.setPage(next.pageIndex + 1);
    },
});

const breakpoint = computed(() => cardsBelowClasses(props.cardsBelow));

type AnyColumn = Column<DataTableFeatures, TData, unknown>;

function label(column: AnyColumn): string {
    return column.columnDef.meta?.label ?? column.id;
}

type MobileItem = {
    id: string;
    cell: Cell<DataTableFeatures, TData, unknown>;
    /** The card's own text, instead of the cell. */
    text: string | null;
    tone: StatusTone;
};

/** The lines of a row's phone card, from its columns' `mobile` meta. Empty values are left out. */
function mobileParts(row: Row<DataTableFeatures, TData>) {
    const parts: Record<'title' | 'status' | 'main' | 'detail', MobileItem[]> =
        { title: [], status: [], main: [], detail: [] };

    for (const cell of row.getAllCells()) {
        const meta = cell.column.columnDef.meta;
        const role = meta?.mobile;

        if (
            role !== 'title' &&
            role !== 'status' &&
            role !== 'main' &&
            role !== 'detail'
        ) {
            continue;
        }

        const own = meta?.mobileText
            ? (meta.mobileText as (row: TData) => string | null)(row.original)
            : undefined;
        const tone = meta?.mobileTone
            ? (meta.mobileTone as (row: TData) => StatusTone)(row.original)
            : 'neutral';
        const value = cell.getValue();
        const item = { id: cell.id, cell, text: own ?? null, tone };

        if (role === 'title') {
            parts.title.push({ ...item, text: null });

            // A title column's text is the line under the title.
            if (own) {
                parts.main.push({ ...item, id: `${cell.id}-main` });
            }

            continue;
        }

        const empty =
            own === undefined
                ? value === null || value === undefined || value === ''
                : own === null || own === '';

        if (!empty) {
            parts[role].push(item);
        }
    }

    return parts;
}

const mobileRows = computed(() =>
    table.getRowModel().rows.map((row) => ({ row, ...mobileParts(row) })),
);

function ariaSort(
    column: AnyColumn,
): 'ascending' | 'descending' | 'none' | undefined {
    if (!column.getCanSort()) {
        return undefined;
    }

    const sorted = column.getIsSorted();

    return sorted === 'asc'
        ? 'ascending'
        : sorted === 'desc'
          ? 'descending'
          : 'none';
}

const toolbarFilters = computed(() =>
    props.columns
        .map((column) => ({ id: column.id, meta: column.meta }))
        .filter((column) => column.id && column.meta?.filter)
        .map((column) => ({
            name: column.id as string,
            label: column.meta?.label ?? (column.id as string),
            type: column.meta?.filter ?? 'faceted',
            options: props.filterOptions[column.id as string] ?? [],
        })),
);

const hideable = computed(() =>
    table
        .getAllLeafColumns()
        .filter((column) => column.getCanHide())
        .map((column) => ({
            id: column.id,
            label: label(column),
            visible: column.getIsVisible(),
        })),
);

const selectedIds = computed(() => Object.keys(rowSelection.value));

const allOnPage = computed<boolean | 'indeterminate'>(() => {
    if (table.getIsAllPageRowsSelected()) {
        return true;
    }

    return table.getIsSomePageRowsSelected() ? 'indeterminate' : false;
});

// Only for people who may export, and only when there is something in the list.
const downloads = computed(() =>
    page.props.auth.can['lists.export'] && (props.rows?.total ?? 0) > 0
        ? props.exportUrl
        : undefined,
);

const numberFormat = new Intl.NumberFormat('en-PH');

const announcement = computed(() =>
    props.rows
        ? `${numberFormat.format(props.rows.data.length)} of ${numberFormat.format(props.rows.total)} rows`
        : '',
);
</script>

<template>
    <div class="flex flex-col gap-4">
        <DataTableToolbar
            v-model:search="server.search.value"
            :search-label="searchLabel"
            :filters="toolbarFilters"
            :values="server.filters.value"
            :facets="facets"
            :has-filters="server.hasFilters.value"
            :hideable="hideable"
            :cards-below="cardsBelow"
            :total="rows?.total"
            @filter="server.setFilter"
            @clear-filters="server.clearFilters"
            @reset="server.reset"
            @toggle-column="
                (id, visible) => table.getColumn(id)?.toggleVisibility(visible)
            "
        >
            <template v-if="$slots['toolbar-actions']" #actions>
                <slot name="toolbar-actions" />
            </template>
            <template v-if="downloads" #export>
                <DataTableExport :url="downloads" />
            </template>
        </DataTableToolbar>

        <DataTableBulkBar
            v-if="selectable && selectedIds.length > 0"
            :count="selectedIds.length"
            @clear="clearSelection"
        >
            <slot
                name="bulk-actions"
                :ids="selectedIds"
                :clear="clearSelection"
            />
        </DataTableBulkBar>

        <EmptyState
            v-if="!rows && loadFailed"
            variant="error"
            @retry="retryLoad(['rows', 'facets'])"
        />

        <TableSkeleton
            v-else-if="!rows"
            :rows="6"
            :columns="Math.min(columns.length, 5)"
            :label="`Loading ${caption.toLowerCase()}`"
            cards
            :cards-below="cardsBelow"
        />

        <EmptyState
            v-else-if="rows.total === 0"
            :variant="server.hasFilters.value ? 'no-results' : 'empty'"
            :title="server.hasFilters.value ? undefined : emptyTitle"
            :description="
                server.hasFilters.value ? undefined : emptyDescription
            "
            @reset="server.reset"
        >
            <template
                v-if="!server.hasFilters.value && $slots['empty-action']"
                #action
            >
                <slot name="empty-action" />
            </template>
        </EmptyState>

        <template v-else>
            <div
                class="overflow-hidden rounded-lg border bg-card transition-opacity"
                :class="server.loading.value ? 'opacity-60' : ''"
                :aria-busy="server.loading.value ? 'true' : undefined"
            >
                <Table :class="breakpoint.table">
                    <TableCaption class="sr-only">{{ caption }}</TableCaption>
                    <TableHeader>
                        <TableRowElement
                            v-for="group in table.getHeaderGroups()"
                            :key="group.id"
                            class="hover:bg-transparent"
                        >
                            <TableHead
                                v-for="header in group.headers"
                                :key="header.id"
                                scope="col"
                                :aria-sort="ariaSort(header.column)"
                                :class="
                                    header.column.id === 'select' ||
                                    header.column.id === 'actions'
                                        ? 'w-12'
                                        : ''
                                "
                            >
                                <Checkbox
                                    v-if="header.column.id === 'select'"
                                    :model-value="allOnPage"
                                    aria-label="Select all rows on this page"
                                    @update:model-value="
                                        table.toggleAllPageRowsSelected(
                                            $event === true,
                                        )
                                    "
                                />
                                <span
                                    v-else-if="header.column.id === 'actions'"
                                    class="sr-only"
                                >
                                    Actions
                                </span>
                                <DataTableColumnHeader
                                    v-else
                                    :label="label(header.column)"
                                    :can-sort="header.column.getCanSort()"
                                    :sorted="header.column.getIsSorted()"
                                    :sort-index="header.column.getSortIndex()"
                                    :show-index="
                                        server.sorting.value.length > 1
                                    "
                                    @toggle="
                                        header.column.getToggleSortingHandler()?.(
                                            $event,
                                        )
                                    "
                                />
                            </TableHead>
                        </TableRowElement>
                    </TableHeader>
                    <TableBody>
                        <TableRowElement
                            v-for="row in table.getRowModel().rows"
                            :key="row.id"
                            :data-state="
                                row.getIsSelected() ? 'selected' : undefined
                            "
                            v-bind="rowAttributes(row.original)"
                        >
                            <TableCell
                                v-for="cell in row.getVisibleCells()"
                                :key="cell.id"
                                :class="
                                    cell.column.id === 'actions'
                                        ? 'text-right'
                                        : ''
                                "
                            >
                                <Checkbox
                                    v-if="cell.column.id === 'select'"
                                    :model-value="row.getIsSelected()"
                                    :aria-label="`Select ${rowName(row.original)}`"
                                    @update:model-value="
                                        row.toggleSelected($event === true)
                                    "
                                />
                                <template
                                    v-else-if="cell.column.id === 'actions'"
                                >
                                    <DataTableRowActions
                                        v-if="rowHasActions(row.original)"
                                        :name="rowName(row.original)"
                                    >
                                        <slot
                                            name="row-actions"
                                            :row="row.original"
                                        />
                                    </DataTableRowActions>
                                </template>
                                <FlexRender v-else :cell="cell" />
                            </TableCell>
                        </TableRowElement>
                    </TableBody>
                </Table>

                <ul :class="breakpoint.cards" :aria-label="caption">
                    <DataTableMobileCard
                        v-for="item in mobileRows"
                        :key="item.row.id"
                        :selected="item.row.getIsSelected()"
                        v-bind="rowAttributes(item.row.original)"
                    >
                        <template v-if="selectable" #select>
                            <Checkbox
                                :model-value="item.row.getIsSelected()"
                                :aria-label="`Select ${rowName(item.row.original)}`"
                                @update:model-value="
                                    item.row.toggleSelected($event === true)
                                "
                            />
                        </template>
                        <template #title>
                            <FlexRender
                                v-for="part in item.title"
                                :key="part.id"
                                :cell="part.cell"
                            />
                        </template>
                        <template v-if="item.status.length > 0" #status>
                            <template
                                v-for="part in item.status"
                                :key="part.id"
                            >
                                <StatusPill
                                    v-if="part.text !== null"
                                    :label="part.text"
                                    :tone="part.tone"
                                />
                                <FlexRender v-else :cell="part.cell" />
                            </template>
                        </template>
                        <template v-if="item.main.length > 0" #main>
                            <template v-for="part in item.main" :key="part.id">
                                <template v-if="part.text !== null">{{
                                    part.text
                                }}</template>
                                <FlexRender v-else :cell="part.cell" />{{ ' ' }}
                            </template>
                        </template>
                        <template v-if="item.detail.length > 0" #details>
                            <span v-for="part in item.detail" :key="part.id">
                                <template v-if="part.text !== null">{{
                                    part.text
                                }}</template>
                                <template v-else>
                                    <span class="sr-only"
                                        >{{ label(part.cell.column) }}:
                                    </span>
                                    <FlexRender :cell="part.cell" />
                                </template>
                            </span>
                        </template>
                        <template
                            v-if="
                                $slots['row-actions'] &&
                                rowHasActions(item.row.original)
                            "
                            #actions
                        >
                            <DataTableRowActions
                                :name="rowName(item.row.original)"
                            >
                                <slot
                                    name="row-actions"
                                    :row="item.row.original"
                                />
                            </DataTableRowActions>
                        </template>
                    </DataTableMobileCard>
                </ul>
            </div>

            <DataTablePagination
                :page="rows.current_page"
                :last-page="rows.last_page"
                :per-page="rows.per_page"
                :from="rows.from"
                :to="rows.to"
                :total="rows.total"
                @page="server.setPage"
                @per-page="server.setPerPage"
            />
        </template>

        <p class="sr-only" aria-live="polite">{{ announcement }}</p>
    </div>
</template>
