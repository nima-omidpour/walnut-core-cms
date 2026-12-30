import { lazy, useEffect } from 'react';
import { type QueryClient } from '@tanstack/react-query';
import {
    createRootRouteWithContext,
    createRoute,
    createRouter,
    lazyRouteComponent,
    Outlet,
    redirect,
} from '@tanstack/react-router';
import { AppLayout } from './components/layout/AppLayout';
import { NotFoundScreen, UnexpectedErrorScreen } from './components/layout/StatusScreen';
import {
    mustSetUpTwoFactor,
    requireAuth,
    requireGuest,
    requireTwoFactorSetup,
} from './features/auth/api';
import { contentTypesQuery, TYPE_NAME, type EntryType } from './features/content-types/api';
import { setLanguage } from './i18n';
import type { CurrentUserData } from './types/generated';

export type RouterContext = { queryClient: QueryClient };

const rootRoute = createRootRouteWithContext<RouterContext>()({ component: Outlet });

const loginRoute = createRoute({
    getParentRoute: () => rootRoute,
    path: '/login',
    beforeLoad: ({ context }) => requireGuest(context.queryClient),
    component: lazyRouteComponent(() => import('./pages/LoginPage')),
});

// Password recovery, for signed-out visitors. The reset email links to /admin/reset-password with
// the token and the address in the query (ResetPasswordNotification).
const forgotPasswordRoute = createRoute({
    getParentRoute: () => rootRoute,
    path: '/forgot-password',
    beforeLoad: ({ context }) => requireGuest(context.queryClient),
    component: lazyRouteComponent(() => import('./pages/ForgotPasswordPage')),
});

const LazyResetPassword = lazy(() => import('./pages/ResetPasswordPage'));
const resetPasswordRoute = createRoute({
    getParentRoute: () => rootRoute,
    path: '/reset-password',
    beforeLoad: ({ context }) => requireGuest(context.queryClient),
    validateSearch: (search: Record<string, unknown>): { token: string; email: string } => ({
        token: typeof search.token === 'string' ? search.token : '',
        email: typeof search.email === 'string' ? search.email : '',
    }),
    component: function ResetPasswordRoute() {
        const { token, email } = resetPasswordRoute.useSearch();
        return <LazyResetPassword token={token} email={email} />;
    },
});

// A role requires two-factor and it is not set up: this is the only screen until it is (task 3.6).
const twoFactorSetupRoute = createRoute({
    getParentRoute: () => rootRoute,
    path: '/two-factor-setup',
    beforeLoad: ({ context }) => requireTwoFactorSetup(context.queryClient),
    component: lazyRouteComponent(() => import('./features/two-factor/TwoFactorRequiredPage')),
});

// Every screen behind sign-in hangs off this route; the guard runs before any of them loads.
const authedRoute = createRoute({
    getParentRoute: () => rootRoute,
    id: 'authed',
    beforeLoad: async ({ context }): Promise<{ user: CurrentUserData }> => {
        const user = await requireAuth(context.queryClient);
        if (mustSetUpTwoFactor(user)) {
            throw redirect({ to: '/two-factor-setup' });
        }
        // The menu, the lists and the editor are built from the registered content types
        // (task 3.2). Without them the built-in two stand in, so a failure here is not fatal.
        if (user.permissions.includes('content.view')) {
            await context.queryClient.ensureQueryData(contentTypesQuery).catch(() => undefined);
        }
        return { user };
    },
    component: function Authed() {
        const { user } = authedRoute.useRouteContext();
        // The account's language wins once signed in; unsupported locales are ignored.
        useEffect(() => {
            void setLanguage(user.locale);
        }, [user.locale]);
        return <Outlet />;
    },
});

// Screens with the admin sidebar and top bar. The editor has its own layout (docs/05).
const layoutRoute = createRoute({
    getParentRoute: () => authedRoute,
    id: 'layout',
    component: function Layout() {
        const { user } = layoutRoute.useRouteContext();
        return <AppLayout user={user} />;
    },
});

const LazyDashboard = lazy(() => import('./pages/DashboardPage'));
const LazyUsers = lazy(() => import('./pages/UsersPage'));
const LazyRoles = lazy(() => import('./pages/RolesPage'));
const LazyProfile = lazy(() => import('./pages/ProfilePage'));
const LazyPosts = lazy(() => import('./pages/PostsPage'));
const LazyPages = lazy(() => import('./pages/PagesPage'));
const LazyContentType = lazy(() => import('./pages/ContentTypePage'));
const LazyTerms = lazy(() => import('./pages/TermsPage'));
const LazyLibrary = lazy(() => import('./pages/LibraryPage'));
const LazyMedia = lazy(() => import('./pages/MediaPage'));
const LazyMenus = lazy(() => import('./pages/MenusPage'));
const LazyAppearance = lazy(() => import('./pages/AppearancePage'));
const LazySettings = lazy(() => import('./pages/SettingsPage'));
const LazyRedirects = lazy(() => import('./pages/RedirectsPage'));
const LazyNotFoundLog = lazy(() => import('./pages/NotFoundLogPage'));
const LazyForms = lazy(() => import('./pages/FormsPage'));
const LazyFormEditor = lazy(() => import('./pages/FormEditorPage'));
const LazySubmissions = lazy(() => import('./pages/SubmissionsPage'));
const LazyActivity = lazy(() => import('./pages/ActivityPage'));
const LazyBackups = lazy(() => import('./pages/BackupsPage'));
const LazySystem = lazy(() => import('./pages/SystemPage'));
// The editor bundle (blocks, Tiptap, dnd-kit) loads only on edit screens (docs/05).
const LazyEntryEditor = lazy(() => import('./pages/EntryEditorPage'));

const dashboardRoute = createRoute({
    getParentRoute: () => layoutRoute,
    path: '/',
    component: LazyDashboard,
});
const postsRoute = createRoute({
    getParentRoute: () => layoutRoute,
    path: '/posts',
    component: LazyPosts,
});
const pagesRoute = createRoute({
    getParentRoute: () => layoutRoute,
    path: '/pages',
    component: LazyPages,
});
// The list of a module's content type (task 3.2); pages and posts keep their own paths.
const contentTypeRoute = createRoute({
    getParentRoute: () => layoutRoute,
    path: '/content/$type',
    component: function ContentTypeRoute() {
        const { type } = contentTypeRoute.useParams();
        return <LazyContentType key={type} type={type} />;
    },
});
const termsRoute = createRoute({
    getParentRoute: () => layoutRoute,
    path: '/terms',
    component: LazyTerms,
});
const libraryRoute = createRoute({
    getParentRoute: () => layoutRoute,
    path: '/library',
    component: LazyLibrary,
});
const mediaRoute = createRoute({
    getParentRoute: () => layoutRoute,
    path: '/media',
    component: LazyMedia,
});
const menusRoute = createRoute({
    getParentRoute: () => layoutRoute,
    path: '/menus',
    component: LazyMenus,
});
const appearanceRoute = createRoute({
    getParentRoute: () => layoutRoute,
    path: '/appearance',
    component: LazyAppearance,
});
const settingsRoute = createRoute({
    getParentRoute: () => layoutRoute,
    path: '/settings',
    component: LazySettings,
});
const redirectsRoute = createRoute({
    getParentRoute: () => layoutRoute,
    path: '/redirects',
    component: LazyRedirects,
});
const notFoundLogRoute = createRoute({
    getParentRoute: () => layoutRoute,
    path: '/redirects/not-found',
    component: LazyNotFoundLog,
});
const formsRoute = createRoute({
    getParentRoute: () => layoutRoute,
    path: '/forms',
    component: LazyForms,
});
// `/forms/new` makes one.
const formEditorRoute = createRoute({
    getParentRoute: () => layoutRoute,
    path: '/forms/$formId',
    component: function FormEditorRoute() {
        const { formId } = formEditorRoute.useParams();
        return <LazyFormEditor key={formId} formId={formId} />;
    },
});
const formMessagesRoute = createRoute({
    getParentRoute: () => layoutRoute,
    path: '/forms/$formId/messages',
    component: function FormMessagesRoute() {
        const { formId } = formMessagesRoute.useParams();
        return <LazySubmissions key={formId} formId={formId} />;
    },
});
const activityRoute = createRoute({
    getParentRoute: () => layoutRoute,
    path: '/activity',
    component: LazyActivity,
});
const backupsRoute = createRoute({
    getParentRoute: () => layoutRoute,
    path: '/backups',
    component: LazyBackups,
});
const systemRoute = createRoute({
    getParentRoute: () => layoutRoute,
    path: '/system',
    component: LazySystem,
});
const usersRoute = createRoute({
    getParentRoute: () => layoutRoute,
    path: '/users',
    component: LazyUsers,
});
const rolesRoute = createRoute({
    getParentRoute: () => layoutRoute,
    path: '/roles',
    component: LazyRoles,
});

const profileRoute = createRoute({
    getParentRoute: () => layoutRoute,
    path: '/profile',
    component: LazyProfile,
});

const entryEditorRoute = createRoute({
    getParentRoute: () => authedRoute,
    path: '/entries/$entryId',
    // `type` is only read for a new entry (/entries/new?type=page). The server checks that the
    // type is registered.
    validateSearch: (search: Record<string, unknown>): { type?: EntryType } =>
        typeof search.type === 'string' && TYPE_NAME.test(search.type) ? { type: search.type } : {},
    component: function EntryEditorRoute() {
        const { entryId } = entryEditorRoute.useParams();
        const { type } = entryEditorRoute.useSearch();
        return <LazyEntryEditor entryId={entryId} type={type} />;
    },
});

export const routeTree = rootRoute.addChildren([
    loginRoute,
    forgotPasswordRoute,
    resetPasswordRoute,
    twoFactorSetupRoute,
    authedRoute.addChildren([
        layoutRoute.addChildren([
            dashboardRoute,
            postsRoute,
            pagesRoute,
            contentTypeRoute,
            termsRoute,
            libraryRoute,
            mediaRoute,
            menusRoute,
            appearanceRoute,
            settingsRoute,
            redirectsRoute,
            notFoundLogRoute,
            formsRoute,
            formEditorRoute,
            formMessagesRoute,
            activityRoute,
            backupsRoute,
            systemRoute,
            usersRoute,
            rolesRoute,
            profileRoute,
        ]),
        entryEditorRoute,
    ]),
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
        defaultNotFoundComponent: NotFoundScreen,
        defaultErrorComponent: UnexpectedErrorScreen,
    });
}

declare module '@tanstack/react-router' {
    interface Register {
        router: ReturnType<typeof createAppRouter>;
    }
}
