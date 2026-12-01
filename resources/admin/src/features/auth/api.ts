import { isAxiosError } from 'axios';
import { queryOptions, type QueryClient } from '@tanstack/react-query';
import { redirect } from '@tanstack/react-router';
import type { ApiItem } from '../../types/api';
import type { CurrentUserData } from '../../types/generated';
import { API_BASE, ensureCsrfCookie, http } from '../../lib/http';

export const meQueryOptions = queryOptions({
    queryKey: ['me'],
    queryFn: async (): Promise<CurrentUserData> => {
        const response = await http.get<ApiItem<CurrentUserData>>(`${API_BASE}/me`, {
            skipAuthRedirect: true,
        });
        return response.data.data;
    },
    staleTime: 60_000,
    retry: false,
});

/** The signed-in user, or null for a guest (401). Other errors are thrown. */
export async function currentUser(queryClient: QueryClient): Promise<CurrentUserData | null> {
    try {
        return await queryClient.ensureQueryData(meQueryOptions);
    } catch (error) {
        if (isAxiosError(error) && error.response?.status === 401) {
            queryClient.removeQueries({ queryKey: meQueryOptions.queryKey });
            return null;
        }
        throw error;
    }
}

/** Route guard: guests are sent to the login screen; signed-in users pass with their data. */
export async function requireAuth(queryClient: QueryClient): Promise<CurrentUserData> {
    const user = await currentUser(queryClient);
    if (user === null) {
        throw redirect({ to: '/login' });
    }
    return user;
}

/** Login screen guard: someone already signed in goes to the dashboard. */
export async function requireGuest(queryClient: QueryClient): Promise<void> {
    if ((await currentUser(queryClient)) !== null) {
        throw redirect({ to: '/' });
    }
}

export async function login(
    queryClient: QueryClient,
    credentials: { login: string; password: string },
) {
    await ensureCsrfCookie();
    const response = await http.post<ApiItem<CurrentUserData>>('/admin/login', credentials, {
        skipAuthRedirect: true,
    });
    queryClient.setQueryData(meQueryOptions.queryKey, response.data.data);
    return response.data.data;
}

export async function logout(queryClient: QueryClient): Promise<void> {
    try {
        await http.post('/admin/logout', undefined, { skipAuthRedirect: true });
    } finally {
        queryClient.clear();
    }
}
