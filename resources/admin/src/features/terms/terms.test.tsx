// @vitest-environment jsdom
import { afterEach, describe, expect, it } from 'vitest';
import { cleanup, screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { InternalAxiosRequestConfig } from 'axios';
import { http } from '../../lib/http';
import { fakeApi, type FakeReply } from '../../test/fakeApi';
import { adminUser, renderPage } from '../../test/render';
import type { TaxonomyData, TermData } from '../../types/generated';
import TermsPage from './TermsPage';

afterEach(cleanup);

const MANAGER = ['content.view', 'content.terms'];

const TAXONOMIES: TaxonomyData[] = [
    {
        id: 1,
        key: 'category',
        name: 'دسته‌ها',
        hierarchical: true,
        built_in: true,
        terms: [
            { id: 10, name: 'خبر', slug: 'news', parent_id: null, position: 0 },
            { id: 11, name: 'ورزش', slug: 'sport', parent_id: null, position: 1 },
            { id: 12, name: 'محلی', slug: 'local', parent_id: 10, position: 0 },
            { id: 13, name: 'شهری', slug: 'city', parent_id: 12, position: 0 },
        ],
    },
    {
        id: 2,
        key: 'tag',
        name: 'برچسب‌ها',
        hierarchical: false,
        built_in: true,
        terms: [{ id: 20, name: 'بیمه', slug: 'insurance', parent_id: null, position: 0 }],
    },
    { id: 3, key: 'topic', name: 'موضوع‌ها', hierarchical: true, built_in: false, terms: [] },
];

type Call = { method: string; url: string; body: unknown };

function serve(extra: (config: InternalAxiosRequestConfig) => FakeReply | null = () => null) {
    const calls: Call[] = [];
    fakeApi(http, (config) => {
        const body = typeof config.data === 'string' ? (JSON.parse(config.data) as unknown) : null;
        calls.push({ method: config.method ?? 'get', url: config.url ?? '', body });
        const reply = extra(config);
        if (reply !== null) {
            return reply;
        }
        if (config.url?.endsWith('/taxonomies') && config.method === 'get') {
            return { status: 200, data: { data: TAXONOMIES } };
        }
        return { status: 204 };
    });
    return calls;
}

const rows = () =>
    screen
        .getAllByRole('listitem')
        .map((li) => `${within(li).getAllByText(/./)[0]?.textContent}@${li.dataset.depth}`);

describe('Categories and tags screen', () => {
    it('renders nested terms in tree order', async () => {
        serve();
        renderPage(TermsPage, { user: adminUser(MANAGER) });

        await screen.findByRole('list', { name: 'دسته‌ها' });
        expect(rows()).toEqual(['خبر@0', 'محلی@1', 'شهری@2', 'ورزش@0']);
        const city = screen.getAllByRole('listitem')[2] as HTMLElement;
        expect(city.getAttribute('aria-level')).toBe('3');
    });

    it('nests a term with the keyboard buttons and sends the whole order', async () => {
        const calls = serve();
        const user = userEvent.setup();
        renderPage(TermsPage, { user: adminUser(MANAGER) });

        await user.click(await screen.findByRole('button', { name: 'زیرمجموعه کردن ورزش' }));

        await waitFor(() => expect(calls.some((c) => c.method === 'put')).toBe(true));
        const put = calls.find((c) => c.method === 'put') as Call;
        expect(put.url).toBe('/api/admin/v1/taxonomies/1/terms/order');
        expect(put.body).toEqual({
            terms: [
                { id: 10, parent_id: null, position: 0 },
                { id: 12, parent_id: 10, position: 0 },
                { id: 13, parent_id: 12, position: 0 },
                { id: 11, parent_id: 10, position: 1 },
            ],
        });
    });

    it('moves a term up with its children', async () => {
        const calls = serve();
        const user = userEvent.setup();
        renderPage(TermsPage, { user: adminUser(MANAGER) });

        await user.click(await screen.findByRole('button', { name: 'بردن ورزش به بالا' }));

        await waitFor(() => expect(calls.some((c) => c.method === 'put')).toBe(true));
        expect((calls.find((c) => c.method === 'put') as Call).body).toEqual({
            terms: [
                { id: 11, parent_id: null, position: 0 },
                { id: 10, parent_id: null, position: 1 },
                { id: 12, parent_id: 10, position: 0 },
                { id: 13, parent_id: 12, position: 0 },
            ],
        });
    });

    it('offers no nesting for tags and no delete for built-in taxonomies', async () => {
        serve();
        const user = userEvent.setup();
        renderPage(TermsPage, { user: adminUser(MANAGER) });

        expect(await screen.findByRole('button', { name: 'تغییر نام' })).toBeTruthy();
        expect(screen.queryByRole('button', { name: 'حذف رده‌بندی' })).toBeNull();

        await user.click(screen.getByRole('tab', { name: 'برچسب‌ها' }));
        await screen.findByRole('list', { name: 'برچسب‌ها' });
        expect(screen.queryByRole('button', { name: /زیرمجموعه کردن/ })).toBeNull();

        await user.click(screen.getByRole('tab', { name: 'موضوع‌ها' }));
        expect(await screen.findByRole('button', { name: 'حذف رده‌بندی' })).toBeTruthy();
    });

    it('shows the tree read-only without content.terms', async () => {
        serve();
        renderPage(TermsPage, { user: adminUser(['content.view']) });

        await screen.findByRole('list', { name: 'دسته‌ها' });
        expect(screen.queryByRole('button', { name: /کشیدن|ویرایش|حذف|افزودن/ })).toBeNull();
        expect(screen.queryByRole('button', { name: 'رده‌بندی تازه' })).toBeNull();
    });

    it('saves a term with its SEO fields', async () => {
        const term: TermData = {
            id: 11,
            taxonomy_id: 1,
            parent_id: null,
            name: 'ورزش',
            slug: 'sport',
            description: null,
            position: 1,
            translations: [],
            seo: {
                title: null,
                description: null,
                canonical: null,
                robots: null,
                og_image_id: null,
            },
        };
        const calls = serve((config) =>
            config.url === '/api/admin/v1/terms/11' ? { status: 200, data: { data: term } } : null,
        );
        const user = userEvent.setup();
        renderPage(TermsPage, { user: adminUser(MANAGER) });

        await user.click(await screen.findByRole('button', { name: 'ویرایش ورزش' }));
        const dialog = await screen.findByRole('dialog');
        await user.type(
            await within(dialog).findByLabelText('عنوان در نتایج جستجو'),
            'اخبار ورزشی',
        );
        await user.type(
            within(dialog).getByLabelText('نشانی اصلی (canonical)'),
            'javascript:alert(1)',
        );
        await user.click(within(dialog).getByRole('button', { name: 'ذخیره' }));

        expect(
            await within(dialog).findByText('نشانی باید با http یا https آغاز شود.'),
        ).toBeTruthy();
        expect(calls.some((c) => c.method === 'patch')).toBe(false);

        const canonical = within(dialog).getByLabelText('نشانی اصلی (canonical)');
        await user.clear(canonical);
        await user.type(canonical, 'https://example.test/sport');
        await user.click(within(dialog).getByRole('button', { name: 'ذخیره' }));

        await waitFor(() => expect(calls.some((c) => c.method === 'patch')).toBe(true));
        expect((calls.find((c) => c.method === 'patch') as Call).body).toEqual({
            name: 'ورزش',
            slug: 'sport',
            description: null,
            parent_id: null,
            seo: {
                title: 'اخبار ورزشی',
                description: null,
                canonical: 'https://example.test/sport',
                robots: null,
            },
        });
    });

    it('warns that children move up before deleting a term', async () => {
        const calls = serve();
        const user = userEvent.setup();
        renderPage(TermsPage, { user: adminUser(MANAGER) });

        await user.click(await screen.findByRole('button', { name: 'حذف خبر' }));
        const dialog = await screen.findByRole('dialog');
        expect(within(dialog).getByText(/زیرمجموعه‌هایش یک سطح بالاتر می‌روند/)).toBeTruthy();
        await user.click(within(dialog).getByRole('button', { name: 'حذف' }));

        await waitFor(() =>
            expect(
                calls.some((c) => c.method === 'delete' && c.url === '/api/admin/v1/terms/10'),
            ).toBe(true),
        );
    });
});
