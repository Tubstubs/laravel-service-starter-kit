import type { Option } from '@/lib/displayOptions';
import type { StatusTone } from '@/types/ui';

/** One page of rows, as Laravel's length-aware paginate() sends it. */
export type Paginated<TRow> = {
    data: TRow[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
};

/** For each faceted filter, how many rows each value would show. */
export type TableFacets = Record<string, Record<string, number>>;

/** The choices of each faceted filter, by filter name (the column id). */
export type TableFilterOptions = Record<string, Option<string>[]>;

/** A row the data table can show: it needs an id for selection and keys. */
export type TableRow = { id: number | string };

/**
 * What a column tells the data table besides its cell.
 *
 * - label: its name in the header, the view options and screen reader text
 * - filter: a filter in the toolbar with the same name as the column id
 * - mobile: on screens under 640px each row is a card with fixed lines. 'title' is the strong first
 *   line (its cell's later lines are left out); 'status' is the pill beside it; 'main' is a line
 *   of normal text under it (two lines at most); 'detail' is a muted item in the last line
 *   (joined by middle dots); 'hidden' is left out. A value that is empty is skipped.
 * - mobileText: the card's text instead of the cell, when a bare value needs words around it
 *   ("20 of 50 requests"); null skips it. On a 'title' column it is the 'main' line under the title;
 *   on a 'status' column it makes the pill
 * - mobileTone: the pill's tone for a 'status' column with mobileText (neutral by default)
 * - canHide: whether the view options can hide it (default true)
 */
export type DataTableColumnMeta = {
    label: string;
    filter?: 'faceted' | 'dateRange';
    mobile?: 'title' | 'status' | 'main' | 'detail' | 'hidden';
    mobileText?: (row: never) => string | null;
    mobileTone?: (row: never) => StatusTone;
    canHide?: boolean;
};

/** The address of a list's file, without its search and filters. */
export type ExportUrl = (format: 'excel' | 'pdf') => string;
