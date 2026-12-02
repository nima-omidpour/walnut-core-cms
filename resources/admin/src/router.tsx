import { lazy } from 'react';
import { type QueryClient } from '@tanstack/react-query';
import {
    createRootRouteWithContext,
    createRoute,
    createRouter,
    lazyRouteComponent,
    Outlet,
} from '@tanstack/react-router';
import { AppLayout } from './components/layout/AppLayout';
import { requireAuth, requireGuest } from './features/auth/api';
import type { CurrentUserData } from './types/generated';

export type RouterContext = { queryClient: QueryClient };

const rootRoute = createRootRouteWithContext<RouterContext>()({ component: Outlet });

const loginRoute = createRoute({
    getParentRoute: () => rootRoute,
    path: '/login',
    beforeLoad: ({ context }) => requireGuest(context.queryClient),
    component: lazyRouteComponent(() => import('./pages/LoginPage')),
});

// Every screen behind sign-in hangs off this route; the guard runs before any of them loads.
const authedRoute = createRoute({
    getParentRoute: () => rootRoute,
    id: 'authed',
    beforeLoad: async ({ context }): Promise<{ user: CurrentUserData }> => ({
        user: await requireAuth(context.queryClient),
    }),
    component: function Authed() {
        const { user } = authedRoute.useRouteContext();
        return <AppLayout user={user} />;
    },
});

const LazyDashboard = lazy(() => import('./pages/DashboardPage'));
const LazyUsers = lazy(() => import('./pages/UsersPage'));
const LazyRoles = lazy(() => import('./pages/RolesPage'));
const LazyProfile = lazy(() => import('./pages/ProfilePage'));

const dashboardRoute = createRoute({
    getParentRoute: () => authedRoute,
    path: '/',
    component: LazyDashboard,
});
const usersRoute = createRoute({
    getParentRoute: () => authedRoute,
    path: '/users',
    component: LazyUsers,
});
const rolesRoute = createRoute({
    getParentRoute: () => authedRoute,
    path: '/roles',
    component: LazyRoles,
});

const profileRoute = createRoute({
    getParentRoute: () => authedRoute,
    path: '/profile',
    component: LazyProfile,
});

export const routeTree = rootRoute.addChildren([
    loginRoute,
    authedRoute.addChildren([dashboardRoute, usersRoute, rolesRoute, profileRoute]),
]);

export function createAppRouter(
    queryClient: QueryClient,
    history?: Parameters<typeof createRouter>[0]['history'],
) {
    return createRouter({
        routeTree,
        basepath: '/admin',
        context: { queryClient },
        history,
        defaultPreload: 'intent',
    });
}

declare module '@tanstack/react-router' {
    interface Register {
        router: ReturnType<typeof createAppRouter>;
    }
}
