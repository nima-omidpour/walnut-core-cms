// @vitest-environment jsdom
import { cleanup, render, screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { RouterProvider, createMemoryHistory } from '@tanstack/react-router';
import { afterEach, beforeAll, describe, expect, it } from 'vitest';
import { DirectionProvider } from './components/direction-provider';
import { ThemeProvider } from './components/theme-provider';
import { http } from './lib/http';
import { normalizeSearch } from './components/layout/CommandPalette';
import { createAppRouter } from './router';
import { fakeApi } from './test/fakeApi';
import type { CurrentUserData } from './types/generated';

afterEach(cleanup);

// The router loads pages lazily, and Vitest compiles each page the first time it is imported.
// Do that once up front, so no test spends its own time limit compiling on a busy machine.
beforeAll(async () => {
    await Promise.all([
        import('./pages/DashboardPage'),
        import('./pages/LoginPage'),
        import('./pages/UsersPage'),
        import('./pages/RolesPage'),
        import('./pages/ProfilePage'),
        import('./pages/EntryEditorPage'),
    ]);
}, 60_000);

function userWith(permissions: string[]): CurrentUserData {
    return {
        id: 1,
        name: 'نیما',
        email: 'n@example.test',
        mobile: null,
        locale: 'fa',
        roles: ['editor'],
        permissions,
        two_factor: { enabled: false, required: false, recovery_codes_left: 0 },
    };
}

function renderAt(path: string) {
    const queryClient = new QueryClient({ defaultOptions: { queries: { retry: false } } });
    const router = createAppRouter(queryClient, createMemoryHistory({ initialEntries: [path] }));
    render(
        <ThemeProvider>
            <DirectionProvider lang="fa">
                <QueryClientProvider client={queryClient}>
                    <RouterProvider router={router} />
                </QueryClientProvider>
            </DirectionProvider>
        </ThemeProvider>,
    );
    return router;
}

describe('admin shell', () => {
    it('opens the entry editor without the admin sidebar', async () => {
        fakeApi(http, (config) =>
            config.url?.endsWith('/me')
                ? { status: 200, data: { data: userWith(['content.view', 'content.create']) } }
                : { status: 200, data: { data: [] } },
        );

        renderAt('/admin/entries/new?type=page');

        expect(await screen.findByLabelText('عنوان')).toBeTruthy();
        expect(screen.getByRole('button', { name: 'پیش‌نمایش' })).toBeTruthy();
        expect(screen.queryByRole('link', { name: 'داشبورد' })).toBeNull();
    });

    it('refuses a new entry to a user without content.create', async () => {
        fakeApi(http, (config) =>
            config.url?.endsWith('/me')
                ? { status: 200, data: { data: userWith(['content.view']) } }
                : { status: 200, data: { data: [] } },
        );

        renderAt('/admin/entries/new');

        expect((await screen.findByRole('alert')).textContent).toBe(
            'شما اجازه دیدن این صفحه را ندارید.',
        );
    });

    it('sends a guest who opens a deep link to the login screen', async () => {
        fakeApi(http, () => ({ status: 401, data: { code: 'unauthenticated' } }));

        const router = renderAt('/admin/users');

        expect(await screen.findByRole('heading', { name: 'ورود به پنل مدیریت' })).toBeTruthy();
        expect(router.state.location.pathname).toBe('/login');
    });

    it('shows the layout to a signed-in user', async () => {
        fakeApi(http, () => ({ status: 200, data: { data: userWith([]) } }));

        renderAt('/admin');

        expect(await screen.findByRole('heading', { name: 'سلام، نیما' })).toBeTruthy();
        // The user card links to the profile; signing out sits beside it.
        expect(screen.getByRole('link', { name: /نیما/ }).getAttribute('href')).toBe(
            '/admin/profile',
        );
        expect(screen.getByRole('button', { name: 'خروج' })).toBeTruthy();
        expect(screen.getByRole('button', { name: /جستجو یا رفتن به/ })).toBeTruthy();
    });

    it('shows only the sidebar items the user has permission for', async () => {
        fakeApi(http, () => ({ status: 200, data: { data: userWith(['users.view']) } }));

        renderAt('/admin');

        expect(await screen.findByRole('link', { name: 'کاربران' })).toBeTruthy();
        expect(screen.getByRole('link', { name: 'داشبورد' })).toBeTruthy();
        expect(screen.queryByRole('link', { name: 'نقش‌ها' })).toBeNull();
    });

    it('hides the whole management group without any of its permissions', async () => {
        fakeApi(http, () => ({ status: 200, data: { data: userWith([]) } }));

        renderAt('/admin');

        await screen.findByRole('link', { name: 'داشبورد' });
        expect(screen.queryByText('مدیریت')).toBeNull();
        expect(screen.queryByRole('link', { name: 'کاربران' })).toBeNull();
    });

    it('opens a deep link for a signed-in user', async () => {
        fakeApi(http, (config) =>
            config.url?.endsWith('/me')
                ? { status: 200, data: { data: userWith(['users.view']) } }
                : {
                      status: 200,
                      data: {
                          data: [],
                          meta: { current_page: 1, per_page: 25, total: 0, last_page: 1 },
                          links: { prev: null, next: null },
                      },
                  },
        );

        renderAt('/admin/users');

        expect(
            await screen.findByRole('heading', { name: 'کاربران' }, { timeout: 5000 }),
        ).toBeTruthy();
    });
});

/** /me answers with the user; every list answers with an empty page. */
function signedInAs(permissions: string[]) {
    fakeApi(http, (config) =>
        config.url?.endsWith('/me')
            ? { status: 200, data: { data: userWith(permissions) } }
            : {
                  status: 200,
                  data: {
                      data: [],
                      meta: { current_page: 1, per_page: 25, total: 0, last_page: 1 },
                      links: { prev: null, next: null },
                  },
              },
    );
}

async function openPaletteWithKeyboard() {
    await screen.findByRole('heading', { name: 'سلام، نیما' });
    await userEvent.keyboard('{Control>}k{/Control}');
    return within(await screen.findByRole('dialog', { name: 'جستجوی سریع' }));
}

function optionNames(palette: ReturnType<typeof within>) {
    return palette.getAllByRole('option').map((option: HTMLElement) => option.textContent);
}

describe('command palette (Ctrl+K)', () => {
    afterEach(() => document.documentElement.classList.remove('dark'));

    it('opens with Ctrl+K, finds a screen and goes there with Enter', async () => {
        signedInAs(['users.view', 'roles.view']);
        const router = renderAt('/admin');

        const palette = await openPaletteWithKeyboard();
        await userEvent.type(palette.getByRole('combobox'), 'نقش');

        expect(optionNames(palette)).toEqual(['نقش‌ها']);
        await userEvent.keyboard('{Enter}');

        await waitFor(() => expect(router.state.location.pathname).toBe('/roles'));
        expect(screen.queryByRole('dialog', { name: 'جستجوی سریع' })).toBeNull();
    });

    it('opens from the search button in the top bar', async () => {
        signedInAs([]);
        renderAt('/admin');
        await screen.findByRole('heading', { name: 'سلام، نیما' });

        await userEvent.click(screen.getByRole('button', { name: /جستجو یا رفتن به/ }));

        expect(await screen.findByRole('dialog', { name: 'جستجوی سریع' })).toBeTruthy();
    });

    it('offers only the screens the user may open, plus the actions', async () => {
        signedInAs(['users.view']);
        renderAt('/admin');

        const palette = await openPaletteWithKeyboard();

        expect(optionNames(palette)).toEqual([
            'داشبورد',
            'کاربران',
            'پروفایل من',
            'تم تیره',
            'خروج',
        ]);
        expect(palette.getByRole('group', { name: 'رفتن به' })).toBeTruthy();
        expect(palette.getByRole('group', { name: 'کارها' })).toBeTruthy();
    });

    it('moves the selection with the arrow keys and opens the chosen one', async () => {
        signedInAs(['users.view']);
        const router = renderAt('/admin');
        const palette = await openPaletteWithKeyboard();
        const combobox = palette.getByRole('combobox');
        const selected = () =>
            palette
                .getAllByRole('option')
                .find((option) => option.getAttribute('aria-selected') === 'true');

        expect(selected()?.textContent).toBe('داشبورد');
        expect(combobox.getAttribute('aria-activedescendant')).toBe(selected()?.id);

        await userEvent.keyboard('{ArrowDown}');
        expect(selected()?.textContent).toBe('کاربران');

        await userEvent.keyboard('{ArrowUp}{ArrowUp}');
        expect(selected()?.textContent).toBe('خروج');

        await userEvent.keyboard('{ArrowDown}{ArrowDown}{Enter}');
        await waitFor(() => expect(router.state.location.pathname).toBe('/users'));
    });

    it('says when nothing matches', async () => {
        signedInAs([]);
        renderAt('/admin');
        const palette = await openPaletteWithKeyboard();

        await userEvent.type(palette.getByRole('combobox'), 'zzz');

        expect(palette.getByRole('status').textContent).toBe('نتیجه‌ای پیدا نشد.');
        expect(palette.queryAllByRole('option')).toHaveLength(0);
    });

    it('closes with Esc and starts empty the next time', async () => {
        signedInAs([]);
        renderAt('/admin');
        const palette = await openPaletteWithKeyboard();
        await userEvent.type(palette.getByRole('combobox'), 'پرو');

        await userEvent.keyboard('{Escape}');
        await waitFor(() => expect(screen.queryByRole('dialog')).toBeNull());

        const again = await openPaletteWithKeyboard();
        expect((again.getByRole('combobox') as HTMLInputElement).value).toBe('');
    });

    it('runs an action: switching the theme', async () => {
        signedInAs([]);
        renderAt('/admin');
        const palette = await openPaletteWithKeyboard();

        await userEvent.click(palette.getByRole('option', { name: 'تم تیره' }));

        expect(document.documentElement.classList.contains('dark')).toBe(true);
    });

    it('matches regardless of Arabic letter forms, spaces, zero-width joiners and digit sets', () => {
        expect(normalizeSearch('كاربر')).toBe(normalizeSearch('کاربر'));
        expect(normalizeSearch('نقش ها')).toBe(normalizeSearch('نقش‌ها'));
        expect(normalizeSearch('۱۴۰۵')).toBe('1405');
        expect(normalizeSearch('Users')).toBe('users');
    });
});
