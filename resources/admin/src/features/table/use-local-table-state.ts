import { useMemo, useState } from 'react';
import { nextSort, type TableState } from './table-state';
import { keepFilters, type TableActions } from './use-server-table';

/**
 * Table state kept in the component instead of the URL, with the same shape as
 * useUrlTableState: for lists inside dialogs (such as the media picker) that must not change
 * the address of the screen behind them.
 */
export function useLocalTableState(initial: Partial<TableState> = {}): {
    state: TableState;
    actions: TableActions;
} {
    const [state, setState] = useState<TableState>({
        page: 1,
        size: 25,
        sort: null,
        filters: {},
        ...initial,
    });

    const actions = useMemo<TableActions>(
        () => ({
            setPage: (page) => setState((current) => ({ ...current, page })),
            setSize: (size) => setState((current) => ({ ...current, size, page: 1 })),
            toggleSort: (key) =>
                setState((current) => ({ ...current, sort: nextSort(current.sort, key), page: 1 })),
            setSort: (sort) => setState((current) => ({ ...current, sort, page: 1 })),
            setFilter: (key, value) =>
                setState((current) => {
                    const filters = { ...current.filters };
                    if (value === '') {
                        delete filters[key];
                    } else {
                        filters[key] = value;
                    }
                    return { ...current, filters, page: 1 };
                }),
            clearFilters: (keep) =>
                setState((current) => ({
                    ...current,
                    filters: keepFilters(current.filters, keep),
                    page: 1,
                })),
        }),
        [],
    );

    return { state, actions };
}
