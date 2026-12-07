import { render } from '@testing-library/react';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import {
    RouterProvider,
    createMemoryHistory,
    createRootRoute,
    createRouter,
} from '@tanstack/react-router';
import type { ComponentType } from 'react';
import { DirectionProvider } from '../components/direction-provider';
import { meQueryOptions } from '../features/auth/api';
import { PasswordConfirmationProvider } from '../features/auth/password-confirmation';
import type { CurrentUserData } from '../types/generated';

/** A signed-in user holding exactly these permissions. */
export function adminUser(permissions: string[]): CurrentUserData {
    return {
        id: 1,
        name: 'نیما',
        email: 'nima@example.test',
        mobile: '09121234567',
        locale: 'fa',
        roles: ['ویراستار'],
        permissions,
        two_factor: { enabled: false, required: false, recovery_codes_left: 0 },
    };
}

/**
 * Renders a page the way the admin does: router (URL state), query client, the signed-in user
 * already loaded, direction, and the password-confirmation dialog.
 */
export function renderPage(
    Page: ComponentType,
    { user, url = '/' }: { user: CurrentUserData; url?: string },
) {
    const queryClient = new QueryClient({ defaultOptions: { queries: { retry: false } } });
    queryClient.setQueryData(meQueryOptions.queryKey, user);

    const router = createRouter({
        routeTree: createRootRoute({ component: () => <Page /> }),
        history: createMemoryHistory({ initialEntries: [url] }),
    });

    render(
        <DirectionProvider lang="fa">
            <PasswordConfirmationProvider>
                <QueryClientProvider client={queryClient}>
                    <RouterProvider router={router} />
                </QueryClientProvider>
            </PasswordConfirmationProvider>
        </DirectionProvider>,
    );

    return { queryClient, router };
}
