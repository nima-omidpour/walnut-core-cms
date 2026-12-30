import { keepPreviousData, useQuery } from '@tanstack/react-query';
import { useNavigate, useSearch } from '@tanstack/react-router';
import { useCallback, useMemo } from 'react';
import { http } from '../../lib/http';
import type { ApiPage } from '../../types/api';
import {
    isFiltered,
    nextSort,
    parseTableState,
    toQueryParams,
    toSearch,
    type DefaultFilters,
    type TableState,
} from './table-state';

export type TableActions = {
    setPage: (page: number) => void;
    setSize: (size: number) => void;
    toggleSort: (key: string) => void;
    /** Sets the sort expression directly (`name`, `-size`); null is the default order. */
    setSort: (sort: string | null) => void;
    setFilter: (key: string, value: string) => void;
    /** Puts every filter except those named in `keep` back to its default, usually none. */
    clearFilters: (keep?: readonly string[]) => void;
};

/** The filters left after clearing all but `keep`. */
export function keepFilters(
    filters: Record<string, string>,
    keep: readonly string[] = [],
): Record<string, string> {
    return Object.fromEntries(Object.entries(filters).filter(([key]) => keep.includes(key)));
}

const NO_DEFAULTS: DefaultFilters = {};

/** Reads and writes the table state in the URL (page, size, sort, filter.*). */
export function useUrlTableState(
    filterKeys: readonly string[],
    defaultFilters: DefaultFilters = NO_DEFAULTS,
): {
    state: TableState;
    actions: TableActions;
} {
    const search = useSearch({ strict: false }) as Record<string, unknown>;
    const navigate = useNavigate();
    const keysSignature = `${filterKeys.join('|')} ${JSON.stringify(defaultFilters)}`;

    const state = useMemo(
        () => parseTableState(search, filterKeys, defaultFilters),
        // The content of the keys and defaults is the real dependency, not their identity.
        // eslint-disable-next-line react-hooks/exhaustive-deps
        [search, keysSignature],
    );

    const update = useCallback(
        (next: TableState, replace = false) => {
            void navigate({
                search: ((previous: Record<string, unknown>) => ({
                    ...previous,
                    ...toSearch(next, filterKeys, defaultFilters),
                })) as never,
                replace,
            });
        },
        // eslint-disable-next-line react-hooks/exhaustive-deps
        [navigate, keysSignature],
    );

    const actions = useMemo<TableActions>(
        () => ({
            setPage: (page) => update({ ...state, page }),
            setSize: (size) => update({ ...state, size, page: 1 }),
            toggleSort: (key) => update({ ...state, sort: nextSort(state.sort, key), page: 1 }),
            setSort: (sort) => update({ ...state, sort, page: 1 }),
            // Typing in a filter replaces history entries instead of filling the back button.
            setFilter: (key, value) => {
                const filters = { ...state.filters };
                if (value === '') {
                    delete filters[key];
                } else {
                    filters[key] = value;
                }
                update({ ...state, filters, page: 1 }, true);
            },
            clearFilters: (keep) =>
                update(
                    {
                        ...state,
                        filters: {
                            ...defaultFilters,
                            ...keepFilters(state.filters, keep),
                        },
                        page: 1,
                    },
                    true,
                ),
        }),
        // eslint-disable-next-line react-hooks/exhaustive-deps
        [state, update, keysSignature],
    );

    return { state, actions };
}

/**
 * A server-side table: the URL holds page, size, sort and filters; TanStack Query fetches the
 * matching page from `endpoint` using the admin API's query format (page[number], filter[x], sort).
 * The previous page stays visible while the next one loads.
 */
export function useServerTable<T>({
    queryKey,
    endpoint,
    filterKeys,
    enabled = true,
    fixedParams,
    defaultFilters = NO_DEFAULTS,
}: {
    queryKey: string;
    endpoint: string;
    filterKeys: readonly string[];
    /** False when the person may not see this list: nothing is requested then. */
    enabled?: boolean;
    /** Filters that always apply and are not in the URL, such as the entry type of a list. */
    fixedParams?: Record<string, string>;
    /** Filters set to a value until the person chooses otherwise, such as the main language. */
    defaultFilters?: DefaultFilters;
}) {
    const { state, actions } = useUrlTableState(filterKeys, defaultFilters);
    const fixedKey = JSON.stringify(fixedParams ?? {});
    const params = useMemo(
        () => ({ ...toQueryParams(state), ...fixedParams }),
        // The caller passes a constant object or a memoised one; its content is the dependency.
        // eslint-disable-next-line react-hooks/exhaustive-deps
        [state, fixedKey],
    );

    const query = useQuery({
        queryKey: [queryKey, params],
        queryFn: async () => (await http.get<ApiPage<T>>(endpoint, { params })).data,
        placeholderData: keepPreviousData,
        retry: false,
        enabled,
    });

    return {
        state,
        actions,
        params,
        query,
        queryKey,
        filtered: isFiltered(state, defaultFilters),
    };
}

export type ServerTable<T> = ReturnType<typeof useServerTable<T>>;
