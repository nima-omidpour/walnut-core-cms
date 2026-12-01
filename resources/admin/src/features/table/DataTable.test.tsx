// @vitest-environment jsdom
import { cleanup, render, screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import {
    RouterProvider,
    createMemoryHistory,
    createRootRoute,
    createRouter,
} from '@tanstack/react-router';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { http } from '../../lib/http';
import { fakeApi, type FakeReply } from '../../test/fakeApi';
import { DataTable, dataColumnHelper, type BulkAction, type FilterConfig } from './DataTable';
import { useServerTable } from './use-server-table';

type Row = { id: number; name: string; status: string };

const helper = dataColumnHelper<Row>();
const columns = helper.columns([
    helper.accessor('name', { header: 'نام', meta: { sortKey: 'name' } }),
    helper.accessor('status', { header: 'وضعیت' }),
]);

const filters: FilterConfig[] = [
    { key: 'q', label: 'جستجو', type: 'text' },
    {
        key: 'status',
        label: 'وضعیت کاربر',
        type: 'select',
        options: [
            { value: 'active', label: 'فعال' },
            { value: 'blocked', label: 'مسدود' },
        ],
    },
];
const FILTER_KEYS = ['q', 'status'];

const rows: Row[] = [
    { id: 1, name: 'علی', status: 'active' },
    { id: 2, name: 'مریم', status: 'blocked' },
    { id: 3, name: 'رضا', status: 'active' },
];

const page = (data: Row[], current = 1, last = 1, total = data.length) => ({
    status: 200,
    data: {
        data,
        meta: { current_page: current, per_page: 25, total, last_page: last },
        links: { prev: null, next: null },
    },
});

function Harness({ bulkActions }: { bulkActions?: BulkAction[] }) {
    const table = useServerTable<Row>({
        queryKey: 'rows',
        endpoint: '/api/admin/v1/users',
        filterKeys: FILTER_KEYS,
    });
    return (
        <DataTable
            table={table}
            columns={columns}
            getRowId={(row) => String(row.id)}
            caption="کاربران"
            filters={filters}
            bulkActions={bulkActions}
        />
    );
}

function renderTable(url = '/', bulkActions?: BulkAction[]) {
    const queryClient = new QueryClient({ defaultOptions: { queries: { retry: false } } });
    const history = createMemoryHistory({ initialEntries: [url] });
    const router = createRouter({
        routeTree: createRootRoute({ component: () => <Harness bulkActions={bulkActions} /> }),
        history,
    });
    render(
        <QueryClientProvider client={queryClient}>
            <RouterProvider router={router} />
        </QueryClientProvider>,
    );
    return { router, history };
}

function track(handler: (params: Record<string, unknown>) => FakeReply | Promise<FakeReply>) {
    const requests: Record<string, unknown>[] = [];
    fakeApi(http, (config) => {
        const params = { ...(config.params as Record<string, unknown>) };
        requests.push(params);
        return handler(params);
    });
    return requests;
}

function deferred<T>() {
    let resolve!: (value: T) => void;
    const promise = new Promise<T>((done) => (resolve = done));
    return { promise, resolve };
}

afterEach(cleanup);

describe('DataTable: server requests', () => {
    it('sends page, size, sort and filters in the admin API format', async () => {
        const requests = track(() => page(rows, 2, 3, 70));

        renderTable('/?page=2&size=50&sort=-name&filter.status=active&filter.q=ali');

        await screen.findByText('علی');
        expect(requests.at(-1)).toEqual({
            'page[number]': 2,
            'page[size]': 50,
            sort: '-name',
            'filter[status]': 'active',
            'filter[q]': 'ali',
        });
    });

    it('asks for the first page, default size and no sort when the URL is empty', async () => {
        const requests = track(() => page(rows));

        renderTable('/');

        await screen.findByText('علی');
        expect(requests).toEqual([{ 'page[number]': 1, 'page[size]': 25 }]);
    });

    it('renders the rows it receives', async () => {
        track(() => page(rows));

        renderTable('/');

        expect(await screen.findByText('مریم')).toBeTruthy();
        expect(screen.getAllByRole('row')).toHaveLength(1 + rows.length);
    });
});

describe('DataTable: state in the URL', () => {
    it('restores page, sort and filters from the URL', async () => {
        track(() => page(rows, 2, 3, 70));

        renderTable('/?page=2&sort=-name&filter.status=active&filter.q=ali');

        await screen.findByText('علی');
        expect(screen.getByText('صفحه ۲ از ۳')).toBeTruthy();
        expect(screen.getByRole('columnheader', { name: /نام/ }).getAttribute('aria-sort')).toBe(
            'descending',
        );
        expect((screen.getByRole('searchbox', { name: 'جستجو' }) as HTMLInputElement).value).toBe(
            'ali',
        );
        expect(screen.getByRole('combobox', { name: 'وضعیت کاربر' }).textContent).toContain('فعال');
    });

    it('cycles sorting through the URL: ascending, descending, back to default', async () => {
        const requests = track(() => page(rows, 1, 1));
        const { router } = renderTable('/');
        await screen.findByText('علی');
        const header = () => screen.getByRole('button', { name: /نام/ });

        await userEvent.click(header());
        await waitFor(() => expect(requests.at(-1)?.sort).toBe('name'));
        expect(router.state.location.search).toMatchObject({ sort: 'name' });
        expect(screen.getByRole('columnheader', { name: /نام/ }).getAttribute('aria-sort')).toBe(
            'ascending',
        );

        await userEvent.click(header());
        await waitFor(() => expect(requests.at(-1)?.sort).toBe('-name'));
        expect(router.state.location.search).toMatchObject({ sort: '-name' });

        await userEvent.click(header());
        await waitFor(() => expect(requests.at(-1)).not.toHaveProperty('sort'));
        expect(router.state.location.search).not.toHaveProperty('sort');
    });

    it('does not offer sorting on a column without a sort key', async () => {
        track(() => page(rows));
        renderTable('/');
        await screen.findByText('علی');

        expect(screen.queryByRole('button', { name: 'وضعیت' })).toBeNull();
        expect(
            screen.getByRole('columnheader', { name: 'وضعیت' }).getAttribute('aria-sort'),
        ).toBeNull();
    });

    it('goes to the next and previous page, and keeps it in the URL', async () => {
        const requests = track((params) => page(rows, Number(params['page[number]']), 3, 70));
        const { router } = renderTable('/');
        await screen.findByText('علی');
        expect(
            (screen.getByRole('button', { name: 'صفحه قبل' }) as HTMLButtonElement).disabled,
        ).toBe(true);

        await userEvent.click(screen.getByRole('button', { name: 'صفحه بعد' }));
        await waitFor(() => expect(requests.at(-1)?.['page[number]']).toBe(2));
        expect(router.state.location.search).toMatchObject({ page: 2 });
        expect(await screen.findByText('صفحه ۲ از ۳')).toBeTruthy();

        await userEvent.click(screen.getByRole('button', { name: 'صفحه قبل' }));
        await waitFor(() => expect(requests.at(-1)?.['page[number]']).toBe(1));
        expect(router.state.location.search).not.toHaveProperty('page');
    });

    it('disables next on the last page', async () => {
        track(() => page(rows, 3, 3, 70));
        renderTable('/?page=3');

        await screen.findByText('علی');

        expect(
            (screen.getByRole('button', { name: 'صفحه بعد' }) as HTMLButtonElement).disabled,
        ).toBe(true);
    });

    it('changes the page size and goes back to page 1', async () => {
        const requests = track(() => page(rows, 2, 3, 70));
        const { router } = renderTable('/?page=2');
        await screen.findByText('علی');

        await userEvent.click(screen.getByRole('combobox', { name: 'تعداد در هر صفحه' }));
        await userEvent.click(await screen.findByRole('option', { name: '۵۰' }));

        await waitFor(() =>
            expect(requests.at(-1)).toMatchObject({ 'page[number]': 1, 'page[size]': 50 }),
        );
        expect(router.state.location.search).toMatchObject({ size: 50 });
        expect(router.state.location.search).not.toHaveProperty('page');
    });

    it('filters by text after a pause in typing and goes back to page 1', async () => {
        const requests = track(() => page(rows, 2, 3, 70));
        const { router } = renderTable('/?page=2');
        await screen.findByText('علی');
        const before = requests.length;

        await userEvent.type(screen.getByRole('searchbox', { name: 'جستجو' }), 'مریم');

        // One request for the finished word, not one per keystroke.
        await waitFor(() =>
            expect(requests.at(-1)).toMatchObject({ 'filter[q]': 'مریم', 'page[number]': 1 }),
        );
        expect(requests.length - before).toBe(1);
        expect(router.state.location.search).toMatchObject({ 'filter.q': 'مریم' });
        expect(router.state.location.search).not.toHaveProperty('page');
    });

    it('filters with a select', async () => {
        const requests = track(() => page(rows));
        const { router } = renderTable('/');
        await screen.findByText('علی');

        await userEvent.click(screen.getByRole('combobox', { name: 'وضعیت کاربر' }));
        await userEvent.click(await screen.findByRole('option', { name: 'مسدود' }));

        await waitFor(() => expect(requests.at(-1)).toMatchObject({ 'filter[status]': 'blocked' }));
        expect(router.state.location.search).toMatchObject({ 'filter.status': 'blocked' });
    });

    it('clears the filters', async () => {
        const requests = track(() => page(rows));
        const { router } = renderTable('/?filter.status=active&filter.q=ali&page=2');
        await screen.findByText('علی');

        await userEvent.click(screen.getByRole('button', { name: 'پاک کردن فیلترها' }));

        await waitFor(() =>
            expect(requests.at(-1)).toEqual({ 'page[number]': 1, 'page[size]': 25 }),
        );
        expect(router.state.location.search).toEqual({});
        expect((screen.getByRole('searchbox', { name: 'جستجو' }) as HTMLInputElement).value).toBe(
            '',
        );
    });

    it('follows the URL when the back button changes it', async () => {
        const requests = track(() => page(rows, 1, 3, 70));
        const { router, history } = renderTable('/');
        await screen.findByText('علی');
        await userEvent.click(screen.getByRole('button', { name: 'صفحه بعد' }));
        await waitFor(() => expect(requests.at(-1)?.['page[number]']).toBe(2));

        history.back();

        await waitFor(() => expect(requests.at(-1)?.['page[number]']).toBe(1));
        expect(router.state.location.search).not.toHaveProperty('page');
    });
});

describe('DataTable: selection and bulk actions', () => {
    const makeActions = () => {
        const onRun = vi.fn();
        return { onRun, actions: [{ label: 'حذف', variant: 'destructive' as const, onRun }] };
    };

    it('shows no checkboxes without bulk actions', async () => {
        track(() => page(rows));
        renderTable('/');
        await screen.findByText('علی');

        expect(screen.queryByRole('checkbox')).toBeNull();
    });

    it('selects rows, shows the count and runs the action with their ids', async () => {
        track(() => page(rows));
        const { onRun, actions } = makeActions();
        renderTable('/', actions);
        await screen.findByText('علی');
        expect(screen.queryByRole('toolbar')).toBeNull();

        const boxes = screen.getAllByRole('checkbox', { name: 'انتخاب این ردیف' });
        await userEvent.click(boxes[0] as HTMLElement);
        await userEvent.click(boxes[2] as HTMLElement);

        expect(screen.getByText('۲ مورد انتخاب شده')).toBeTruthy();
        await userEvent.click(
            within(screen.getByRole('toolbar')).getByRole('button', { name: 'حذف' }),
        );

        expect(onRun).toHaveBeenCalledExactlyOnceWith(['1', '3']);
        await waitFor(() => expect(screen.queryByRole('toolbar')).toBeNull());
        expect((boxes[0] as HTMLInputElement).checked).toBe(false);
    });

    it('selects and unselects every row on the page', async () => {
        track(() => page(rows));
        const { actions } = makeActions();
        renderTable('/', actions);
        await screen.findByText('علی');
        const all = screen.getByRole('checkbox', {
            name: 'انتخاب همه ردیف‌های این صفحه',
        }) as HTMLInputElement;

        await userEvent.click(all);
        expect(screen.getByText('۳ مورد انتخاب شده')).toBeTruthy();
        expect(all.checked).toBe(true);

        await userEvent.click(
            screen.getAllByRole('checkbox', { name: 'انتخاب این ردیف' })[1] as HTMLElement,
        );
        expect(all.checked).toBe(false);
        expect(all.indeterminate).toBe(true);

        await userEvent.click(all);
        expect(all.checked).toBe(true);
        await userEvent.click(all);
        expect(screen.queryByRole('toolbar')).toBeNull();
    });

    it('disables the action while it runs, so it cannot run twice', async () => {
        track(() => page(rows));
        const pending = deferred<void>();
        const onRun = vi.fn(() => pending.promise);
        renderTable('/', [{ label: 'حذف', onRun }]);
        await screen.findByText('علی');
        await userEvent.click(
            screen.getAllByRole('checkbox', { name: 'انتخاب این ردیف' })[0] as HTMLElement,
        );
        const button = within(screen.getByRole('toolbar')).getByRole('button', {
            name: 'حذف',
        }) as HTMLButtonElement;

        await userEvent.click(button);
        expect(button.disabled).toBe(true);
        await userEvent.click(button);
        expect(onRun).toHaveBeenCalledTimes(1);

        pending.resolve();
        await waitFor(() => expect(screen.queryByRole('toolbar')).toBeNull());
    });

    it('drops the selection when the page changes', async () => {
        track((params) => page(rows, Number(params['page[number]']), 3, 70));
        const { actions } = makeActions();
        renderTable('/', actions);
        await screen.findByText('علی');
        await userEvent.click(
            screen.getAllByRole('checkbox', { name: 'انتخاب این ردیف' })[0] as HTMLElement,
        );
        expect(screen.getByRole('toolbar')).toBeTruthy();

        await userEvent.click(screen.getByRole('button', { name: 'صفحه بعد' }));

        await waitFor(() => expect(screen.queryByRole('toolbar')).toBeNull());
    });
});

describe('DataTable: loading, empty and error states', () => {
    it('shows a loading state, then the rows', async () => {
        const gate = deferred<FakeReply>();
        track(() => gate.promise);
        renderTable('/');

        expect(await screen.findByRole('status')).toBeTruthy();
        expect(screen.getByRole('status').textContent).toBe('در حال بارگذاری…');
        expect(screen.getByRole('table').getAttribute('aria-busy')).toBe('true');
        expect(screen.queryByText('علی')).toBeNull();

        gate.resolve(page(rows));

        expect(await screen.findByText('علی')).toBeTruthy();
        expect(screen.queryByRole('status')).toBeNull();
        expect(screen.getByRole('table').getAttribute('aria-busy')).toBe('false');
    });

    it('keeps showing the current rows while the next page loads', async () => {
        const gate = deferred<FakeReply>();
        let calls = 0;
        track(() => (++calls === 1 ? page(rows, 1, 3, 70) : gate.promise));
        renderTable('/');
        await screen.findByText('علی');

        await userEvent.click(screen.getByRole('button', { name: 'صفحه بعد' }));

        await waitFor(() =>
            expect(screen.getByRole('table').getAttribute('aria-busy')).toBe('true'),
        );
        expect(screen.getByText('علی')).toBeTruthy();

        gate.resolve(page([{ id: 9, name: 'سارا', status: 'active' }], 2, 3, 70));
        expect(await screen.findByText('سارا')).toBeTruthy();
    });

    it('shows an empty state', async () => {
        track(() => page([]));
        renderTable('/');

        expect(await screen.findByText('موردی برای نمایش نیست.')).toBeTruthy();
        expect(screen.queryByRole('button', { name: 'پاک کردن فیلترها' })).toBeNull();
    });

    it('says when filters are why nothing shows, and offers to clear them', async () => {
        track(() => page([]));
        renderTable('/?filter.q=zzz');

        expect(await screen.findByText('موردی با این فیلترها پیدا نشد.')).toBeTruthy();
        expect(screen.getByRole('button', { name: 'پاک کردن فیلترها' })).toBeTruthy();
    });

    it('shows an error with a retry that loads the rows', async () => {
        let calls = 0;
        const requests = track(() =>
            ++calls === 1 ? { status: 500, data: { code: 'server_error' } } : page(rows),
        );
        renderTable('/');

        expect((await screen.findByRole('alert')).textContent).toContain(
            'بارگذاری فهرست انجام نشد.',
        );
        expect(screen.queryByText('علی')).toBeNull();

        await userEvent.click(screen.getByRole('button', { name: 'تلاش دوباره' }));

        expect(await screen.findByText('علی')).toBeTruthy();
        expect(screen.queryByRole('alert')).toBeNull();
        expect(requests).toHaveLength(2);
    });
});
