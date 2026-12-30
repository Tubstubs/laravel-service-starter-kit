import { router, usePage } from '@inertiajs/vue3';
import type { SortingState } from '@tanstack/vue-table';
import { useDebounceFn } from '@vueuse/core';
import { computed, ref, watch } from 'vue';
import type { ComputedRef, Ref } from 'vue';

export const PER_PAGE_OPTIONS = [10, 25, 50, 100] as const;
export const DEFAULT_PER_PAGE = 25;

type Options = {
    /** The page props to reload, for example ['rows', 'facets']. */
    only: string[];
    /** The sort the server uses when none is asked for, like "-date". */
    defaultSort?: string;
};

type Params = {
    search: string;
    filters: Record<string, string>;
    sort: string;
    page: number;
    perPage: number;
};

export type ServerTable = {
    search: Ref<string>;
    filters: ComputedRef<Record<string, string>>;
    sorting: ComputedRef<SortingState>;
    page: ComputedRef<number>;
    perPage: ComputedRef<number>;
    hasFilters: ComputedRef<boolean>;
    loading: Ref<boolean>;
    setFilter: (name: string, value: string | null) => void;
    /** Drops every filter but keeps the search text. */
    clearFilters: () => void;
    setSorting: (sorting: SortingState) => void;
    setPage: (page: number) => void;
    setPerPage: (perPage: number) => void;
    reset: () => void;
};

/** "-date,name" into tanstack's sorting state, and back. */
export function parseSort(sort: string): SortingState {
    return sort
        .split(',')
        .filter((term) => term.replace('-', '') !== '')
        .map((term) => ({
            id: term.replace(/^-/, ''),
            desc: term.startsWith('-'),
        }));
}

export function formatSort(sorting: SortingState): string {
    return sorting.map((sort) => `${sort.desc ? '-' : ''}${sort.id}`).join(',');
}

function readParams(url: string): Params {
    const query = new URLSearchParams(url.split('?')[1] ?? '');
    const filters: Record<string, string> = {};

    query.forEach((value, key) => {
        const match = /^filter\[([a-z0-9_]+)\]$/i.exec(key);

        if (match && value !== '') {
            filters[match[1]] = value;
        }
    });

    const perPage = Number(query.get('per_page'));
    const page = Number(query.get('page'));

    return {
        search: query.get('search') ?? '',
        filters,
        sort: query.get('sort') ?? '',
        page: Number.isInteger(page) && page > 0 ? page : 1,
        perPage: (PER_PAGE_OPTIONS as readonly number[]).includes(perPage)
            ? perPage
            : DEFAULT_PER_PAGE,
    };
}

// Readable addresses: filter[status]=open,pending and 2026-12-01..2026-12-15 stay as typed.
function encode(value: string): string {
    return encodeURIComponent(value).replace(/%2C/gi, ',');
}

/** Builds the query string; defaults are left out so addresses stay short. */
function buildQuery(params: Params, defaultSort: string): string {
    const parts: string[] = [];

    if (params.search !== '') {
        parts.push(`search=${encode(params.search)}`);
    }

    Object.keys(params.filters)
        .sort()
        .forEach((name) => {
            parts.push(`filter[${name}]=${encode(params.filters[name])}`);
        });

    if (params.sort !== '' && params.sort !== defaultSort) {
        parts.push(`sort=${encode(params.sort)}`);
    }

    if (params.page > 1) {
        parts.push(`page=${params.page}`);
    }

    if (params.perPage !== DEFAULT_PER_PAGE) {
        parts.push(`per_page=${params.perPage}`);
    }

    return parts.join('&');
}

/**
 * Keeps a server-side data table's search, filters, sort and page in the address bar,
 * and reloads only the table's props when they change. The address is the only
 * place the state lives, so a link or the back button shows the same list.
 *
 * Any change but the page goes back to page 1. Search waits 300 ms after typing
 * stops and replaces the history entry instead of adding one per letter.
 */
export function useServerTable(options: Options): ServerTable {
    const page = usePage();
    const defaultSort = options.defaultSort ?? '';

    const params = computed(() => readParams(page.url));
    const search = ref(params.value.search);
    const loading = ref(false);

    // Back and forward buttons change the address without typing; follow them.
    watch(
        () => params.value.search,
        (value) => {
            search.value = value;
        },
    );

    function visit(changes: Partial<Params>, replace = false): void {
        const next: Params = { ...params.value, page: 1, ...changes };
        const query = buildQuery(next, defaultSort);
        const path = page.url.split('?')[0];

        router.get(
            query === '' ? path : `${path}?${query}`,
            {},
            {
                only: options.only,
                preserveState: true,
                preserveScroll: true,
                replace,
                onStart: () => {
                    loading.value = true;
                },
                onFinish: () => {
                    loading.value = false;
                },
            },
        );
    }

    const searchLater = useDebounceFn((value: string) => {
        if (value.trim() !== params.value.search) {
            visit({ search: value.trim() }, true);
        }
    }, 300);

    watch(search, (value) => {
        void searchLater(value);
    });

    return {
        search,
        filters: computed(() => params.value.filters),
        sorting: computed(() => parseSort(params.value.sort || defaultSort)),
        page: computed(() => params.value.page),
        perPage: computed(() => params.value.perPage),
        hasFilters: computed(
            () =>
                params.value.search !== '' ||
                Object.keys(params.value.filters).length > 0,
        ),
        loading,
        setFilter: (name, value) => {
            const filters = { ...params.value.filters };

            if (value === null || value === '') {
                delete filters[name];
            } else {
                filters[name] = value;
            }

            visit({ filters });
        },
        clearFilters: () => visit({ filters: {} }),
        setSorting: (sorting) => visit({ sort: formatSort(sorting) }),
        setPage: (target) => visit({ page: target }),
        setPerPage: (perPage) => visit({ perPage }),
        reset: () => {
            search.value = '';
            visit({ search: '', filters: {} });
        },
    };
}
