// @vitest-environment jsdom
import { afterEach, describe, expect, it } from 'vitest';
import { cleanup, screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { InternalAxiosRequestConfig } from 'axios';
import { http } from '../../lib/http';
import { fakeApi, type FakeReply } from '../../test/fakeApi';
import { adminUser, renderPage } from '../../test/render';
import type { EntrySummaryData } from '../../types/generated';
import { EntryListPage } from './EntryListPage';

afterEach(cleanup);

const EDITOR = [
    'content.view',
    'content.create',
    'content.update',
    'content.publish',
    'content.delete',
];

function row(overrides: Partial<EntrySummaryData>): EntrySummaryData {
    return {
        id: 1,
        type: 'post',
        locale: 'fa',
        title: 'نوشته',
        slug: 'post',
        status: 'draft',
        excerpt: null,
        parent_id: null,
        author: { id: 1, name: 'نیما' },
        terms: [],
        published_at: null,
        created_at: '2025-06-01T08:00:00+00:00',
        updated_at: '2025-06-01T08:00:00+00:00',
        deleted_at: null,
        abilities: { update: true, publish: true, delete: true },
        translation_outdated: false,
        outdated_translations: [],
        ...overrides,
    };
}

const ROWS: EntrySummaryData[] = [
    row({ id: 1, title: 'پیش‌نویس اول', slug: 'draft-one', status: 'draft' }),
    row({
        id: 2,
        title: 'منتشرشده',
        slug: 'live',
        status: 'published',
        published_at: '2025-05-01T08:00:00+00:00',
    }),
    row({
        id: 3,
        title: 'بدون حذف',
        slug: 'no-delete',
        status: 'pending',
        abilities: { update: true, publish: false, delete: false },
    }),
];

type Request = { method: string; url: string; params: Record<string, unknown>; body: unknown };

/** A fake admin API for the list; `bulk` answers the bulk endpoint. */
function api(rows: EntrySummaryData[] = ROWS) {
    const requests: Request[] = [];
    fakeApi(http, (config: InternalAxiosRequestConfig): FakeReply => {
        const request: Request = {
            method: (config.method ?? 'get').toUpperCase(),
            url: (config.url ?? '').replace('/api/admin/v1', ''),
            params: { ...(config.params as Record<string, unknown>) },
            body: typeof config.data === 'string' ? JSON.parse(config.data) : null,
        };
        requests.push(request);
        if (request.url === '/entries/bulk') {
            const ids = (request.body as { ids: number[] }).ids;
            return { status: 200, data: { data: { succeeded: ids, failed: [] } } };
        }
        return {
            status: 200,
            data: {
                data: rows,
                meta: { current_page: 1, per_page: 25, total: rows.length, last_page: 1 },
                links: { prev: null, next: null },
            },
        };
    });
    return requests;
}

function renderList(type: 'post' | 'page' = 'post', permissions = EDITOR) {
    const user = adminUser(permissions);
    return renderPage(() => <EntryListPage type={type} />, { user });
}

const listRequests = (requests: Request[]) => requests.filter((r) => r.method === 'GET');

describe('entry list', () => {
    it('lists only the entries of the type it shows', async () => {
        const requests = api();
        renderList('page');

        expect(await screen.findByText('پیش‌نویس اول')).toBeTruthy();
        expect(listRequests(requests).at(-1)?.params['filter[type]']).toBe('page');
        expect(screen.getByRole('heading', { name: 'برگه‌ها' })).toBeTruthy();
    });

    it('sets the status filter from the status tabs', async () => {
        const requests = api();
        renderList();
        await screen.findByText('پیش‌نویس اول');

        const tabs = within(screen.getByRole('tablist', { name: 'وضعیت' }));
        await userEvent.click(tabs.getByRole('tab', { name: 'پیش‌نویس' }));

        await waitFor(() =>
            expect(listRequests(requests).at(-1)?.params['filter[status]']).toBe('draft'),
        );
        expect(listRequests(requests).at(-1)?.params['filter[type]']).toBe('post');
        expect(tabs.getByRole('tab', { name: 'پیش‌نویس' }).getAttribute('aria-selected')).toBe(
            'true',
        );
    });

    it('publishes the selected entries in bulk and refreshes the list', async () => {
        const requests = api();
        renderList();
        await screen.findByText('پیش‌نویس اول');
        const user = userEvent.setup();

        await user.click(
            screen.getAllByRole('checkbox', { name: 'انتخاب این ردیف' })[0] as HTMLElement,
        );
        await user.click(
            screen.getAllByRole('checkbox', { name: 'انتخاب این ردیف' })[1] as HTMLElement,
        );
        const before = listRequests(requests).length;
        await user.click(screen.getByRole('button', { name: 'انتشار انتخاب‌ها' }));

        await waitFor(() =>
            expect(requests.find((r) => r.url === '/entries/bulk')?.body).toEqual({
                action: 'publish',
                ids: [1, 2],
            }),
        );
        await waitFor(() => expect(listRequests(requests).length).toBeGreaterThan(before));
    });

    it('moves the selected entries to the trash only after confirmation', async () => {
        const requests = api();
        renderList();
        await screen.findByText('پیش‌نویس اول');
        const user = userEvent.setup();

        await user.click(
            screen.getAllByRole('checkbox', { name: 'انتخاب این ردیف' })[0] as HTMLElement,
        );
        await user.click(screen.getByRole('button', { name: 'انتقال انتخاب‌ها به زباله‌دان' }));

        const dialog = await screen.findByRole('dialog');
        expect(requests.some((r) => r.url === '/entries/bulk')).toBe(false);

        await user.click(within(dialog).getByRole('button', { name: 'انتقال به زباله‌دان' }));

        await waitFor(() =>
            expect(requests.find((r) => r.url === '/entries/bulk')?.body).toEqual({
                action: 'trash',
                ids: [1],
            }),
        );
    });

    it('offers quick publish and trash only where the entry allows them', async () => {
        api();
        renderList();
        await screen.findByText('پیش‌نویس اول');

        const draftRow = screen
            .getByRole('link', { name: 'پیش‌نویس اول' })
            .closest('tr') as HTMLElement;
        expect(within(draftRow).getByRole('button', { name: 'انتشار' })).toBeTruthy();
        expect(within(draftRow).getByRole('button', { name: 'زباله‌دان' })).toBeTruthy();

        const publishedRow = screen
            .getByRole('link', { name: 'منتشرشده' })
            .closest('tr') as HTMLElement;
        expect(within(publishedRow).queryByRole('button', { name: 'انتشار' })).toBeNull();

        const noDeleteRow = screen
            .getByRole('link', { name: 'بدون حذف' })
            .closest('tr') as HTMLElement;
        expect(within(noDeleteRow).queryByRole('button', { name: 'انتشار' })).toBeNull();
        expect(within(noDeleteRow).queryByRole('button', { name: 'زباله‌دان' })).toBeNull();
    });

    it('quick publish sends that one entry to the bulk endpoint', async () => {
        const requests = api();
        renderList();
        await screen.findByText('پیش‌نویس اول');

        const draftRow = screen
            .getByRole('link', { name: 'پیش‌نویس اول' })
            .closest('tr') as HTMLElement;
        await userEvent.click(within(draftRow).getByRole('button', { name: 'انتشار' }));

        await waitFor(() =>
            expect(requests.find((r) => r.url === '/entries/bulk')?.body).toEqual({
                action: 'publish',
                ids: [1],
            }),
        );
    });

    it('hides bulk actions and the create button without their permissions', async () => {
        api();
        renderList('post', ['content.view']);
        await screen.findByText('پیش‌نویس اول');

        // A view-only list has no selection column, so no bulk action can start.
        expect(screen.queryAllByRole('checkbox', { name: 'انتخاب این ردیف' })).toHaveLength(0);
        expect(screen.queryByRole('button', { name: 'انتشار انتخاب‌ها' })).toBeNull();
        expect(screen.queryByRole('button', { name: 'انتقال انتخاب‌ها به زباله‌دان' })).toBeNull();
        expect(screen.queryByRole('link', { name: 'نوشته تازه' })).toBeNull();
    });

    it('shows the create link to a user with content.create', async () => {
        api();
        renderList();
        await screen.findByText('پیش‌نویس اول');

        expect(screen.getByRole('link', { name: 'نوشته تازه' })).toBeTruthy();
    });

    it('refuses the list to a user without content.view and asks nothing', async () => {
        const requests = api();
        renderList('post', []);

        expect((await screen.findByRole('alert')).textContent).toBe(
            'شما اجازه دیدن این صفحه را ندارید.',
        );
        expect(listRequests(requests)).toHaveLength(0);
    });
});
