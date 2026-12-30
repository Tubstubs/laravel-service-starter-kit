import {
    columnVisibilityFeature,
    createColumnHelper,
    metaHelper,
    rowPaginationFeature,
    rowSelectionFeature,
    rowSortingFeature,
    tableFeatures,
} from '@tanstack/vue-table';
import type { ColumnDef, ColumnHelper, RowData } from '@tanstack/vue-table';
import type { DataTableColumnMeta } from '@/types/table';

/**
 * The table features every data table uses. Sorting, filtering and paging happen on
 * the server (TableQueryService); the table keeps the state and draws it.
 */
export const dataTableFeatures = tableFeatures({
    columnVisibilityFeature,
    rowSortingFeature,
    rowSelectionFeature,
    rowPaginationFeature,
    columnMeta: metaHelper<DataTableColumnMeta>(),
});

export type DataTableFeatures = typeof dataTableFeatures;

export type DataTableColumn<TData extends RowData> = ColumnDef<
    DataTableFeatures,
    TData,
    any
>;

/**
 * Typed column definitions for a page's data table:
 *
 *     const column = dataTableColumns<UserRow>();
 *     const columns = [
 *         column.accessor('name', { enableSorting: true, meta: { label: 'Name', mobile: 'title' } }),
 *     ];
 *
 * A column's id is also its sort and filter name on the server.
 */
export function dataTableColumns<TData extends RowData>(): ColumnHelper<
    DataTableFeatures,
    TData
> {
    return createColumnHelper<DataTableFeatures, TData>();
}
