import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { RouterProvider } from '@tanstack/react-router';
import './src/i18n';
import { I18nDirectionProvider } from './src/components/direction-provider';
import { ThemeProvider } from './src/components/theme-provider';
import { PasswordConfirmationProvider } from './src/features/auth/password-confirmation';
import { Toaster } from './src/components/ui/toaster';
import { setUnauthenticatedHandler } from './src/lib/http';
import { createAppRouter } from './src/router';
import './src/styles.css';

const queryClient = new QueryClient({
    defaultOptions: { queries: { refetchOnWindowFocus: false } },
});
const router = createAppRouter(queryClient);

// A 401 anywhere means the session ended: forget cached data and show the login screen.
setUnauthenticatedHandler(() => {
    queryClient.clear();
    if (router.state.location.pathname !== '/login') {
        void router.navigate({ to: '/login' });
    }
});

const container = document.getElementById('admin-root');
if (container === null) {
    throw new Error('Missing #admin-root');
}

createRoot(container).render(
    <StrictMode>
        <ThemeProvider>
            <I18nDirectionProvider>
                <PasswordConfirmationProvider>
                    <QueryClientProvider client={queryClient}>
                        <RouterProvider router={router} />
                        <Toaster />
                    </QueryClientProvider>
                </PasswordConfirmationProvider>
            </I18nDirectionProvider>
        </ThemeProvider>
    </StrictMode>,
);
