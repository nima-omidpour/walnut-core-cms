// @vitest-environment jsdom
import { act, cleanup, screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { InternalAxiosRequestConfig } from 'axios';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { ThemeProvider } from '../../components/theme-provider';
import { http } from '../../lib/http';
import { fakeApi, type FakeReply } from '../../test/fakeApi';
import { adminUser, renderPage } from '../../test/render';
import type {
    CurrentUserData,
    EntryAutosaveData,
    EntryData,
    TaxonomyData,
} from '../../types/generated';
import { definitions } from '../blocks/test-utils';
import { EntryEditor } from './EntryEditor';
import { publishPlan } from './PublishDialog';
import { AUTOSAVE_INTERVAL_MS } from './use-autosave';
import { readingMinutes, wordCount } from './text-stats';

afterEach(() => {
    cleanup();
    vi.useRealTimers();
});

const EDITOR = ['content.view', 'content.create', 'content.update', 'content.publish'];

function entryFixture(overrides: Partial<EntryData> = {}): EntryData {
    return {
        id: 12,
        type: 'post',
        locale: 'fa',
        title: 'نوشته نمونه',
        slug: 'نوشته-نمونه',
        status: 'draft',
        excerpt: null,
        content: [],
        fields: { featured_image: 5, subtitle: 'زیرعنوان' },
        parent_id: null,
        template: null,
        author: { id: 1, name: 'نیما' },
        translations: [],
        terms: [],
        seo: { title: null, description: null, canonical: null, robots: null, og_image_id: null },
        published_at: null,
        created_at: '2025-06-01T08:00:00+00:00',
        updated_at: '2025-06-01T08:00:00+00:00',
        deleted_at: null,
        abilities: { update: true, publish: true, delete: true },
        ...overrides,
    };
}

const taxonomies: TaxonomyData[] = [
    {
        id: 1,
        key: 'category',
        name: 'Categories',
        hierarchical: true,
        built_in: true,
        terms: [
            { id: 3, name: 'خبر', slug: 'news', parent_id: null, position: 0 },
            { id: 4, name: 'اقتصاد', slug: 'economy', parent_id: 3, position: 0 },
        ],
    },
    {
        id: 2,
        key: 'tag',
        name: 'Tags',
        hierarchical: false,
        built_in: true,
        terms: [{ id: 9, name: 'بیمه', slug: 'insurance', parent_id: null, position: 0 }],
    },
];

type Call = { method: string; url: string; body: Record<string, unknown> };

/** A fake API that records every call; `reply` answers by method and path. */
function api(reply: (call: Call) => FakeReply | undefined = () => undefined) {
    const calls: Call[] = [];
    fakeApi(http, (config: InternalAxiosRequestConfig) => {
        const call: Call = {
            method: (config.method ?? 'get').toUpperCase(),
            url: (config.url ?? '').replace('/api/admin/v1', ''),
            body: typeof config.data === 'string' ? JSON.parse(config.data) : {},
        };
        calls.push(call);
        const scripted = reply(call);
        if (scripted !== undefined) {
            return scripted;
        }
        if (call.method === 'PUT' && call.url.endsWith('/autosave')) {
            return {
                status: 200,
                data: {
                    data: {
                        target: 'entry',
                        saved_at: '2025-06-01T08:05:00+00:00',
                        entry: entryFixture({
                            ...call.body,
                            updated_at: '2025-06-01T08:05:00+00:00',
                        } as Partial<EntryData>),
                    },
                },
            };
        }
        return { status: 200, data: { data: entryFixture() } };
    });
    return calls;
}

async function renderEditor({
    entry = entryFixture(),
    autosave = null,
    user = adminUser(EDITOR),
}: {
    entry?: EntryData | null;
    autosave?: EntryAutosaveData | null;
    user?: CurrentUserData;
} = {}) {
    const rendered = renderPage(
        () => (
            <ThemeProvider>
                <EntryEditor
                    entry={entry}
                    type="post"
                    autosave={autosave}
                    definitions={definitions}
                    taxonomies={taxonomies}
                    user={user}
                />
            </ThemeProvider>
        ),
        { user },
    );
    await screen.findByLabelText('عنوان');
    return rendered;
}

const writes = (calls: Call[]) => calls.filter((call) => call.method !== 'GET');

describe('autosave', () => {
    it('saves every 30 seconds while there are changes, and skips a tick with nothing new', async () => {
        vi.useFakeTimers({ toFake: ['setInterval', 'clearInterval'] });
        const calls = api();
        await renderEditor();
        const user = userEvent.setup();

        // Nothing changed yet: the first tick saves nothing.
        await act(() => vi.advanceTimersByTimeAsync(AUTOSAVE_INTERVAL_MS));
        expect(writes(calls)).toHaveLength(0);

        await user.type(screen.getByLabelText('عنوان'), ' تازه');
        await act(() => vi.advanceTimersByTimeAsync(AUTOSAVE_INTERVAL_MS - 1));
        expect(writes(calls)).toHaveLength(0);

        await act(() => vi.advanceTimersByTimeAsync(1));
        await waitFor(() => expect(writes(calls)).toHaveLength(1));
        expect(writes(calls)[0]).toMatchObject({
            method: 'PUT',
            url: '/entries/12/autosave',
            body: { title: 'نوشته نمونه تازه', updated_at: '2025-06-01T08:00:00+00:00' },
        });
        expect(await screen.findByText(/ذخیره شد/)).toBeTruthy();

        // Saved and unchanged since: the next tick is skipped.
        await act(() => vi.advanceTimersByTimeAsync(AUTOSAVE_INTERVAL_MS));
        expect(writes(calls)).toHaveLength(1);

        // A new change is saved on the following tick, with the updated_at of the last save.
        await user.type(screen.getByLabelText('عنوان'), '!');
        await act(() => vi.advanceTimersByTimeAsync(AUTOSAVE_INTERVAL_MS));
        await waitFor(() => expect(writes(calls)).toHaveLength(2));
        expect(writes(calls)[1]?.body.updated_at).toBe('2025-06-01T08:05:00+00:00');
    });

    it('says when the changes of a published entry went to the autosaved copy', async () => {
        vi.useFakeTimers({ toFake: ['setInterval', 'clearInterval'] });
        const published = entryFixture({
            status: 'published',
            published_at: '2025-05-01T08:00:00Z',
        });
        api((call) =>
            call.method === 'PUT'
                ? {
                      status: 200,
                      data: {
                          data: {
                              target: 'copy',
                              saved_at: '2025-06-01T08:05:00+00:00',
                              entry: published,
                          },
                      },
                  }
                : undefined,
        );
        await renderEditor({ entry: published });

        await userEvent.setup().type(screen.getByLabelText('عنوان'), '!');
        await act(() => vi.advanceTimersByTimeAsync(AUTOSAVE_INTERVAL_MS));

        expect(await screen.findByText(/هنوز منتشر نشده/)).toBeTruthy();
        // "Update" stays available: the live entry does not have these changes yet.
        expect(screen.getByRole('button', { name: 'به‌روزرسانی' }).hasAttribute('disabled')).toBe(
            false,
        );
    });

    it('offers to restore an autosaved copy, and discards it on request', async () => {
        const calls = api();
        const published = entryFixture({
            status: 'published',
            published_at: '2025-05-01T08:00:00Z',
        });
        await renderEditor({
            entry: published,
            autosave: {
                title: 'عنوان خودکار',
                slug: null,
                excerpt: 'خلاصه خودکار',
                content: [],
                fields: null,
                terms: [9],
                seo: {
                    title: null,
                    description: null,
                    canonical: null,
                    robots: null,
                    og_image_id: null,
                },
                saved_at: '2025-06-01T09:00:00+00:00',
            },
        });
        const user = userEvent.setup();

        expect(screen.getByText(/خودکار ذخیره شده/)).toBeTruthy();
        await user.click(screen.getByRole('button', { name: 'بازگرداندن تغییرات' }));

        expect((screen.getByLabelText('عنوان') as HTMLInputElement).value).toBe('عنوان خودکار');
        expect((screen.getByLabelText('خلاصه') as HTMLTextAreaElement).value).toBe('خلاصه خودکار');
        expect((screen.getByRole('checkbox', { name: 'بیمه' }) as HTMLInputElement).checked).toBe(
            true,
        );
        expect(screen.queryByRole('button', { name: 'دور انداختن' })).toBeNull();
        expect(writes(calls)).toHaveLength(0);
    });

    it('discards an autosaved copy', async () => {
        const calls = api((call) => (call.method === 'DELETE' ? { status: 204 } : undefined));
        await renderEditor({
            entry: entryFixture({ status: 'published', published_at: '2025-05-01T08:00:00Z' }),
            autosave: {
                title: 'x',
                slug: null,
                excerpt: null,
                content: [],
                fields: null,
                terms: [],
                seo: {
                    title: null,
                    description: null,
                    canonical: null,
                    robots: null,
                    og_image_id: null,
                },
                saved_at: '2025-06-01T09:00:00+00:00',
            },
        });

        await userEvent.setup().click(screen.getByRole('button', { name: 'دور انداختن' }));

        await waitFor(() =>
            expect(writes(calls)).toEqual([
                { method: 'DELETE', url: '/entries/12/autosave', body: {} },
            ]),
        );
        expect(screen.queryByRole('button', { name: 'بازگرداندن تغییرات' })).toBeNull();
    });
});

describe('unsaved-changes guard', () => {
    it('blocks navigation while there are unsaved changes, until the user chooses to leave', async () => {
        api();
        const { router } = await renderEditor();
        const user = userEvent.setup();
        await user.type(screen.getByLabelText('عنوان'), '!');

        await act(async () => {
            router.history.push('/elsewhere');
        });

        const dialog = await screen.findByRole('dialog');
        expect(within(dialog).getByText('تغییرات ذخیره نشده‌اند')).toBeTruthy();
        expect(router.state.location.pathname).toBe('/');

        await user.click(within(dialog).getByRole('button', { name: 'ماندن در ویرایشگر' }));
        await waitFor(() => expect(screen.queryByRole('dialog')).toBeNull());
        expect(router.state.location.pathname).toBe('/');

        await act(async () => {
            router.history.push('/elsewhere');
        });
        await user.click(
            within(await screen.findByRole('dialog')).getByRole('button', {
                name: 'رفتن بدون ذخیره',
            }),
        );
        await waitFor(() => expect(router.state.location.pathname).toBe('/elsewhere'));
    });

    it('lets the user leave when nothing changed', async () => {
        api();
        const { router } = await renderEditor();

        await act(async () => {
            router.history.push('/elsewhere');
        });

        await waitFor(() => expect(router.state.location.pathname).toBe('/elsewhere'));
        expect(screen.queryByRole('dialog')).toBeNull();
    });
});

describe('edit conflict', () => {
    it('shows a conflict message on 409 and stops autosaving', async () => {
        vi.useFakeTimers({ toFake: ['setInterval', 'clearInterval'] });
        const calls = api((call) =>
            call.method === 'PUT'
                ? {
                      status: 409,
                      data: {
                          message: 'conflict',
                          code: 'edit_conflict',
                          current_updated_at: '2025-06-01T08:03:00+00:00',
                      },
                  }
                : undefined,
        );
        await renderEditor();
        await userEvent.setup().type(screen.getByLabelText('عنوان'), '!');

        await act(() => vi.advanceTimersByTimeAsync(AUTOSAVE_INTERVAL_MS));

        const alert = await screen.findByRole('alert');
        expect(alert.textContent).toContain('کس دیگری');
        expect(within(alert).getByRole('button', { name: 'بارگذاری نسخه تازه' })).toBeTruthy();

        await act(() => vi.advanceTimersByTimeAsync(AUTOSAVE_INTERVAL_MS * 2));
        expect(writes(calls)).toHaveLength(1);
    });

    it('reloads the latest version from the conflict message', async () => {
        vi.useFakeTimers({ toFake: ['setInterval', 'clearInterval'] });
        api((call) => {
            if (call.method === 'PUT') {
                return { status: 409, data: { message: 'conflict', code: 'edit_conflict' } };
            }
            if (call.method === 'GET' && call.url === '/entries/12') {
                return {
                    status: 200,
                    data: {
                        data: entryFixture({
                            title: 'نسخه همکار',
                            updated_at: '2025-06-01T08:03:00+00:00',
                        }),
                    },
                };
            }
            return undefined;
        });
        await renderEditor();
        const user = userEvent.setup();
        await user.type(screen.getByLabelText('عنوان'), '!');
        await act(() => vi.advanceTimersByTimeAsync(AUTOSAVE_INTERVAL_MS));

        await user.click(await screen.findByRole('button', { name: 'بارگذاری نسخه تازه' }));

        await waitFor(() =>
            expect((screen.getByLabelText('عنوان') as HTMLInputElement).value).toBe('نسخه همکار'),
        );
        expect(screen.queryByRole('alert')).toBeNull();
    });
});

describe('publishing', () => {
    it('sends a Jalali publish date and Tehran time as UTC when scheduling', async () => {
        vi.useFakeTimers({ toFake: ['Date'] });
        vi.setSystemTime(new Date('2025-07-01T00:00:00Z'));
        const calls = api();
        await renderEditor();
        const user = userEvent.setup();

        await user.type(screen.getByLabelText('روز انتشار'), '۱۴۰۴/۰۵/۱۰');
        await user.tab();
        const time = screen.getByLabelText('ساعت انتشار');
        await user.clear(time);
        await user.type(time, '۰۹:۳۰');
        await user.tab();

        await user.click(screen.getByRole('button', { name: 'زمان‌بندی…' }));
        await user.click(
            within(await screen.findByRole('dialog')).getByRole('button', { name: 'زمان‌بندی' }),
        );

        await waitFor(() =>
            expect(writes(calls).map((call) => `${call.method} ${call.url}`)).toEqual([
                'PATCH /entries/12',
                'POST /entries/12/schedule',
            ]),
        );
        // 1404/05/10 09:30 in Tehran (UTC+03:30) is 2025-08-01 06:00 UTC.
        expect(writes(calls)[1]?.body).toEqual({ published_at: '2025-08-01T06:00:00.000Z' });
    });

    it('shows a stored publish date as a Jalali date and Tehran time', async () => {
        api();
        await renderEditor({
            entry: entryFixture({ status: 'scheduled', published_at: '2025-08-01T06:00:00+00:00' }),
        });

        expect((screen.getByLabelText('روز انتشار') as HTMLInputElement).value).toBe('۱۴۰۴/۰۵/۱۰');
        expect((screen.getByLabelText('ساعت انتشار') as HTMLInputElement).value).toBe('۰۹:۳۰');
    });

    it('chooses what "Publish…" does from the status, date and permission', () => {
        const now = new Date('2025-07-01T00:00:00Z');
        const draft = entryFixture();
        expect(publishPlan(draft, null, true, now)).toBe('now');
        expect(publishPlan(draft, '2025-06-01T00:00:00Z', true, now)).toBe('now');
        expect(publishPlan(draft, '2025-08-01T00:00:00Z', true, now)).toBe('schedule');
        expect(publishPlan(entryFixture({ status: 'published' }), null, true, now)).toBe('update');
        expect(publishPlan(draft, null, false, now)).toBe('submit');
        expect(publishPlan(entryFixture({ status: 'pending' }), null, false, now)).toBe('update');
        expect(publishPlan(null, null, true, now)).toBe('now');
    });

    it('lets an author without publish rights submit for review instead', async () => {
        const calls = api();
        await renderEditor({
            entry: entryFixture({ abilities: { update: true, publish: false, delete: true } }),
            user: adminUser(['content.view', 'content.create', 'content.update']),
        });
        const user = userEvent.setup();

        expect(screen.queryByLabelText('روز انتشار')).toBeNull();
        await user.click(screen.getByRole('button', { name: 'ارسال برای بررسی…' }));
        await user.click(
            within(await screen.findByRole('dialog')).getByRole('button', { name: 'ارسال' }),
        );

        await waitFor(() =>
            expect(writes(calls).map((call) => `${call.method} ${call.url}`)).toEqual([
                'PATCH /entries/12',
                'POST /entries/12/submit',
            ]),
        );
    });
});

describe('sidebar', () => {
    it('binds slug, terms, summary and featured image to the form and saves them', async () => {
        const calls = api();
        await renderEditor({
            entry: entryFixture({
                terms: [{ id: 9, name: 'بیمه', slug: 'insurance', taxonomy: 'tag' }],
            }),
        });
        const user = userEvent.setup();

        // Loaded values are shown.
        const slug = screen.getByLabelText('نامک') as HTMLInputElement;
        expect(slug.value).toBe('نوشته-نمونه');
        expect((screen.getByRole('checkbox', { name: 'بیمه' }) as HTMLInputElement).checked).toBe(
            true,
        );
        expect(screen.getByText(`${window.location.origin}/نوشته-نمونه`)).toBeTruthy();
        expect(screen.getByText('#۵')).toBeTruthy();

        await user.clear(slug);
        await user.type(slug, 'news-post');
        expect(screen.getByText(`${window.location.origin}/news-post`)).toBeTruthy();
        await user.click(screen.getByRole('checkbox', { name: 'اقتصاد' }));
        await user.click(screen.getByRole('checkbox', { name: 'بیمه' }));
        await user.type(screen.getByLabelText('خلاصه'), 'یک خلاصه کوتاه');
        await user.click(screen.getByRole('button', { name: 'حذف تصویر شاخص' }));

        // The search result preview follows the form.
        expect(screen.getAllByText('یک خلاصه کوتاه').length).toBeGreaterThan(0);

        await user.click(screen.getByRole('button', { name: 'انتشار…' }));
        await user.click(
            within(await screen.findByRole('dialog')).getByRole('button', { name: 'انتشار' }),
        );

        await waitFor(() => expect(writes(calls)[0]?.method).toBe('PATCH'));
        expect(writes(calls)[0]?.body).toEqual({
            title: 'نوشته نمونه',
            slug: 'news-post',
            excerpt: 'یک خلاصه کوتاه',
            content: [],
            // Other custom fields are kept.
            fields: { featured_image: null, subtitle: 'زیرعنوان' },
            terms: [4],
            updated_at: '2025-06-01T08:00:00+00:00',
        });
        await waitFor(() => expect(writes(calls)[1]?.url).toBe('/entries/12/publish'));
    });

    it('nests categories under their parent', async () => {
        api();
        await renderEditor();

        const parent = screen.getByRole('checkbox', { name: 'خبر' }).closest('li');
        expect(parent).not.toBeNull();
        expect(
            within(parent as HTMLElement).getByRole('checkbox', { name: 'اقتصاد' }),
        ).toBeTruthy();
    });

    it('moves the entry to the trash after confirming', async () => {
        const calls = api();
        await renderEditor();
        const user = userEvent.setup();

        await user.click(screen.getByRole('button', { name: 'انتقال به زباله‌دان' }));
        await user.click(
            within(await screen.findByRole('dialog')).getByRole('button', {
                name: 'انتقال به زباله‌دان',
            }),
        );

        await waitFor(() =>
            expect(writes(calls)).toEqual([{ method: 'DELETE', url: '/entries/12', body: {} }]),
        );
    });

    it('is read-only for a user who may not edit the entry', async () => {
        api();
        await renderEditor({
            entry: entryFixture({ abilities: { update: false, publish: false, delete: false } }),
        });

        expect(screen.getByText(/اجازه ویرایش آن را ندارید/)).toBeTruthy();
        expect((screen.getByLabelText('نامک') as HTMLInputElement).disabled).toBe(true);
        expect(screen.queryByRole('button', { name: 'انتقال به زباله‌دان' })).toBeNull();
    });
});

describe('preview', () => {
    it('saves unsaved changes, then opens the signed preview link in a new tab', async () => {
        const tab = { opener: {}, location: { href: '' }, close: vi.fn() };
        const open = vi.spyOn(window, 'open').mockReturnValue(tab as unknown as Window);
        const calls = api((call) =>
            call.url === '/entries/12/preview'
                ? {
                      status: 201,
                      data: { data: { url: '/preview/entries/12?signature=abc', expires_at: '' } },
                  }
                : undefined,
        );
        await renderEditor();
        const user = userEvent.setup();
        await user.type(screen.getByLabelText('عنوان'), '!');

        await user.click(screen.getByRole('button', { name: 'پیش‌نمایش' }));

        await waitFor(() => expect(tab.location.href).toBe('/preview/entries/12?signature=abc'));
        expect(open).toHaveBeenCalledWith('', '_blank');
        expect(tab.opener).toBeNull();
        expect(writes(calls).map((call) => `${call.method} ${call.url}`)).toEqual([
            'PUT /entries/12/autosave',
            'POST /entries/12/preview',
        ]);
        open.mockRestore();
    });
});

describe('new entry', () => {
    it('creates the entry on the first save and keeps editing it', async () => {
        const calls = api((call) =>
            call.method === 'POST' && call.url === '/entries'
                ? { status: 201, data: { data: entryFixture({ id: 30, title: 'تازه' }) } }
                : undefined,
        );
        const { router } = await renderEditor({ entry: null });
        const user = userEvent.setup();
        await user.type(screen.getByLabelText('عنوان'), 'تازه');

        await user.click(screen.getByRole('button', { name: 'انتشار…' }));
        await user.click(
            within(await screen.findByRole('dialog')).getByRole('button', { name: 'انتشار' }),
        );

        await waitFor(() =>
            expect(writes(calls).map((call) => `${call.method} ${call.url}`)).toEqual([
                'POST /entries',
                'POST /entries/30/publish',
            ]),
        );
        expect(writes(calls)[0]?.body).toMatchObject({ type: 'post', title: 'تازه' });
        expect(writes(calls)[0]?.body).not.toHaveProperty('updated_at');
        expect(router.state.location.pathname).toBe('/entries/30');
    });
});

describe('word count', () => {
    it('counts the words of every block, nested ones included', () => {
        const blocks = [
            {
                id: 'a',
                type: 'paragraph',
                v: 1,
                attrs: { text: [{ type: 'text', text: 'سلام دنیا' }] },
            },
            {
                id: 'b',
                type: 'columns',
                v: 1,
                attrs: {},
                children: [
                    {
                        id: 'c',
                        type: 'button',
                        v: 1,
                        attrs: { label: 'کتاب‌ها را ببینید', url: 'https://example.com/a b' },
                    },
                ],
            },
        ];
        expect(wordCount(blocks)).toBe(5);
        expect(readingMinutes(0)).toBe(0);
        expect(readingMinutes(5)).toBe(1);
        expect(readingMinutes(401)).toBe(3);
    });
});
