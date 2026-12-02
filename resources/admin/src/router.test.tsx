// @vitest-environment jsdom
import { cleanup, render, screen } from '@testing-library/react';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { RouterProvider, createMemoryHistory } from '@tanstack/react-router';
import { afterEach, describe, expect, it } from 'vitest';
import { DirectionProvider } from './components/direction-provider';
import { ThemeProvider } from './components/theme-provider';
import { http } from './lib/http';
import { createAppRouter } from './router';
import { fakeApi } from './test/fakeApi';
import type { CurrentUserData } from './types/generated';

afterEach(cleanup);

function userWith(permissions: string[]): CurrentUserData {
    return {
        id: 1,
        name: 'نیما',
        email: 'n@example.test',
        mobile: null,
        locale: 'fa',
        roles: ['editor'],
        permissions,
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
    it('sends a guest who opens a deep link to the login screen', async () => {
        fakeApi(http, () => ({ status: 401, data: { code: 'unauthenticated' } }));

        const router = renderAt('/admin/users');

        expect(await screen.findByRole('heading', { name: 'ورود به پنل مدیریت' })).toBeTruthy();
        expect(router.state.location.pathname).toBe('/login');
    });

    it('shows the layout to a signed-in user', async () => {
        fakeApi(http, () => ({ status: 200, data: { data: userWith([]) } }));

        renderAt('/admin');

        expect(await screen.findByRole('heading', { name: 'داشبورد' })).toBeTruthy();
        expect(screen.getByText('نیما')).toBeTruthy();
        expect(screen.getByRole('button', { name: 'خروج' })).toBeTruthy();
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
