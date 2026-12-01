import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { RouterProvider } from '@tanstack/react-router';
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
        <QueryClientProvider client={queryClient}>
            <RouterProvider router={router} />
        </QueryClientProvider>
    </StrictMode>,
);
