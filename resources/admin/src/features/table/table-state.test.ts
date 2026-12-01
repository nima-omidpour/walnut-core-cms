import { describe, expect, it } from 'vitest';
import {
    DEFAULT_PAGE_SIZE,
    nextSort,
    parseTableState,
    sortDirection,
    toQueryParams,
    toSearch,
    type TableState,
} from './table-state';

const keys = ['q', 'status'];

describe('parseTableState', () => {
    it('uses defaults for an empty URL', () => {
        expect(parseTableState({}, keys)).toEqual({
            page: 1,
            size: DEFAULT_PAGE_SIZE,
            sort: null,
            filters: {},
        });
    });

    it('reads page, size, sort and filters', () => {
        expect(
            parseTableState(
                { page: 3, size: 50, sort: '-name', 'filter.status': 'active', 'filter.q': 'ali' },
                keys,
            ),
        ).toEqual({ page: 3, size: 50, sort: '-name', filters: { status: 'active', q: 'ali' } });
    });

    it('keeps a numeric-looking filter as a string', () => {
        // The router parses ?filter.q=123 into the number 123.
        expect(parseTableState({ 'filter.q': 123 }, keys).filters).toEqual({ q: '123' });
    });

    it.each([
        [{ page: 0 }, 1],
        [{ page: -4 }, 1],
        [{ page: 2.5 }, 1],
        [{ page: 'abc' }, 1],
        [{ page: '7' }, 7],
    ])('reads page from %j as %s', (search, page) => {
        expect(parseTableState(search, keys).page).toBe(page);
    });

    it('ignores a page size that is not offered', () => {
        expect(parseTableState({ size: 7 }, keys).size).toBe(DEFAULT_PAGE_SIZE);
        expect(parseTableState({ size: 1000 }, keys).size).toBe(DEFAULT_PAGE_SIZE);
    });

    it.each(['name; drop table', '--name', 'a b', '', 42])('ignores the sort %j', (sort) => {
        expect(parseTableState({ sort }, keys).sort).toBeNull();
    });

    it('ignores filters it does not know and empty ones', () => {
        expect(parseTableState({ 'filter.other': 'x', 'filter.q': '' }, keys).filters).toEqual({});
    });
});

describe('toSearch', () => {
    const state: TableState = { page: 2, size: 50, sort: 'name', filters: { q: 'ali' } };

    it('writes what differs from the defaults', () => {
        expect(toSearch(state, keys)).toEqual({
            page: 2,
            size: 50,
            sort: 'name',
            'filter.q': 'ali',
            'filter.status': undefined,
        });
    });

    it('leaves defaults out so they disappear from the URL', () => {
        expect(
            toSearch({ page: 1, size: DEFAULT_PAGE_SIZE, sort: null, filters: {} }, keys),
        ).toEqual({
            page: undefined,
            size: undefined,
            sort: undefined,
            'filter.q': undefined,
            'filter.status': undefined,
        });
    });

    it('round-trips through parseTableState', () => {
        const search = toSearch(state, keys);
        expect(parseTableState(search, keys)).toEqual(state);
    });
});

describe('toQueryParams', () => {
    it('builds the admin API query', () => {
        expect(
            toQueryParams({
                page: 2,
                size: 25,
                sort: '-name',
                filters: { status: 'active', q: 'ali' },
            }),
        ).toEqual({
            'page[number]': 2,
            'page[size]': 25,
            sort: '-name',
            'filter[status]': 'active',
            'filter[q]': 'ali',
        });
    });

    it('leaves out sort and filters when there are none', () => {
        expect(toQueryParams({ page: 1, size: 25, sort: null, filters: {} })).toEqual({
            'page[number]': 1,
            'page[size]': 25,
        });
    });
});

describe('sorting', () => {
    it('cycles ascending, descending, default', () => {
        expect(nextSort(null, 'name')).toBe('name');
        expect(nextSort('name', 'name')).toBe('-name');
        expect(nextSort('-name', 'name')).toBeNull();
    });

    it('starts ascending on another column', () => {
        expect(nextSort('-created_at', 'name')).toBe('name');
    });

    it('reports the direction of a column', () => {
        expect(sortDirection('name', 'name')).toBe('asc');
        expect(sortDirection('-name', 'name')).toBe('desc');
        expect(sortDirection('-name', 'email')).toBeNull();
        expect(sortDirection(null, 'name')).toBeNull();
    });
});
