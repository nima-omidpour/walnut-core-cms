// Table state lives in the URL, so a filtered, sorted page can be bookmarked, shared and
// restored with the back button. These helpers are pure; useUrlTableState wires them to the router.

export const PAGE_SIZES = [10, 25, 50, 100] as const;
export const DEFAULT_PAGE_SIZE = 25;

const FILTER_PREFIX = 'filter.';
const SORT_PATTERN = /^-?[A-Za-z0-9_.]+$/;

export type TableState = {
    page: number;
    size: number;
    /** An API sort expression: `name` ascending, `-name` descending, null for the default order. */
    sort: string | null;
    filters: Record<string, string>;
};

/** Reads the table state from URL search params, ignoring anything invalid. */
export function parseTableState(
    search: Record<string, unknown>,
    filterKeys: readonly string[],
): TableState {
    const page = Number(search.page);
    const size = Number(search.size);
    const sort =
        typeof search.sort === 'string' && SORT_PATTERN.test(search.sort) ? search.sort : null;

    const filters: Record<string, string> = {};
    for (const key of filterKeys) {
        // The router parses `?filter.q=123` as a number; filters are always strings here.
        const value = search[FILTER_PREFIX + key];
        if (value !== undefined && value !== null && String(value) !== '') {
            filters[key] = String(value);
        }
    }

    return {
        page: Number.isInteger(page) && page >= 1 ? page : 1,
        size: (PAGE_SIZES as readonly number[]).includes(size) ? size : DEFAULT_PAGE_SIZE,
        sort,
        filters,
    };
}

/**
 * The URL search params for a table state. Defaults become `undefined` so the router leaves them
 * out of the URL (and removes them when merged over the current search).
 */
export function toSearch(
    state: TableState,
    filterKeys: readonly string[],
): Record<string, unknown> {
    const search: Record<string, unknown> = {
        page: state.page === 1 ? undefined : state.page,
        size: state.size === DEFAULT_PAGE_SIZE ? undefined : state.size,
        sort: state.sort ?? undefined,
    };
    for (const key of filterKeys) {
        search[FILTER_PREFIX + key] =
            state.filters[key] === undefined ? undefined : state.filters[key];
    }
    return search;
}

/** The query parameters for the admin API (docs/04): page[number], page[size], sort, filter[x]. */
export function toQueryParams(state: TableState): Record<string, string | number> {
    const params: Record<string, string | number> = {
        'page[number]': state.page,
        'page[size]': state.size,
    };
    if (state.sort !== null) {
        params.sort = state.sort;
    }
    for (const [key, value] of Object.entries(state.filters)) {
        params[`filter[${key}]`] = value;
    }
    return params;
}

/** Clicking a sortable header cycles ascending, descending, then back to the default order. */
export function nextSort(current: string | null, key: string): string | null {
    if (current === key) {
        return `-${key}`;
    }
    if (current === `-${key}`) {
        return null;
    }
    return key;
}

export function sortDirection(current: string | null, key: string): 'asc' | 'desc' | null {
    if (current === key) {
        return 'asc';
    }
    return current === `-${key}` ? 'desc' : null;
}
