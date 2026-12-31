import { isAxiosError } from 'axios';
import { queryOptions, type QueryClient } from '@tanstack/react-query';
import { redirect } from '@tanstack/react-router';
import type { ApiError, ApiItem } from '../../types/api';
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

/** Saves the signed-in user's own language; every screen reads the answer from the cache. */
export async function saveOwnLanguage(queryClient: QueryClient, locale: string): Promise<void> {
    const response = await http.patch<ApiItem<CurrentUserData>>(`${API_BASE}/me`, { locale });
    // A read that started before the save must not put the old language back.
    await queryClient.cancelQueries({ queryKey: meQueryOptions.queryKey });
    queryClient.setQueryData(meQueryOptions.queryKey, response.data.data);
    // The users screen shows this user too.
    void queryClient.invalidateQueries({ queryKey: ['users'] });
}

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

/**
 * Must set up two-factor before using the admin: a role requires it and it is not on yet
 * (the API answers 403 two_factor_setup_required until then). Read defensively, so a user
 * object without the field never blocks anyone.
 */
export function mustSetUpTwoFactor(user: CurrentUserData): boolean {
    const status = user.two_factor as CurrentUserData['two_factor'] | undefined;
    return status !== undefined && status.required && !status.enabled;
}

/**
 * Signs in with email or mobile and password. Resolves to the user, or to null when the account
 * has two-factor on and a code is needed next (passTwoFactorChallenge).
 */
export async function login(
    queryClient: QueryClient,
    credentials: { login: string; password: string },
): Promise<CurrentUserData | null> {
    await ensureCsrfCookie();
    const response = await http.post<Partial<ApiItem<CurrentUserData>> & { two_factor?: boolean }>(
        '/admin/login',
        credentials,
        { skipAuthRedirect: true },
    );
    if (response.data.two_factor === true || response.data.data === undefined) {
        return null;
    }
    queryClient.setQueryData(meQueryOptions.queryKey, response.data.data);
    return response.data.data;
}

/** The second sign-in step: a code from the authenticator app, or a recovery code. */
export async function passTwoFactorChallenge(
    queryClient: QueryClient,
    input: { code?: string; recovery_code?: string; trust_device: boolean },
): Promise<CurrentUserData> {
    const response = await http.post<ApiItem<CurrentUserData>>(
        '/admin/two-factor-challenge',
        input,
        { skipAuthRedirect: true },
    );
    queryClient.setQueryData(meQueryOptions.queryKey, response.data.data);
    return response.data.data;
}

/** The server's message for a failed auth request: the first field error, else the message. */
export function authErrorMessage(caught: unknown): string | undefined {
    if (!isAxiosError<ApiError>(caught)) {
        return undefined;
    }
    const data = caught.response?.data;
    const fieldError = data?.errors === undefined ? undefined : Object.values(data.errors)[0]?.[0];
    return fieldError ?? data?.message;
}

/**
 * Asks for a password reset link. The server answers the same whether or not the account
 * exists, so the screen can never be used to find out who has one.
 */
export async function requestPasswordReset(email: string): Promise<void> {
    await ensureCsrfCookie();
    await http.post('/admin/forgot-password', { email }, { skipAuthRedirect: true });
}

/** Sets a new password with the token from the reset email. */
export async function resetPassword(input: {
    token: string;
    email: string;
    password: string;
    password_confirmation: string;
}): Promise<void> {
    await ensureCsrfCookie();
    await http.post('/admin/reset-password', input, { skipAuthRedirect: true });
}

/** Guard of the forced setup screen: only for someone who must set up two-factor. */
export async function requireTwoFactorSetup(queryClient: QueryClient): Promise<CurrentUserData> {
    const user = await requireAuth(queryClient);
    if (!mustSetUpTwoFactor(user)) {
        throw redirect({ to: '/' });
    }
    return user;
}

export async function logout(queryClient: QueryClient): Promise<void> {
    try {
        await http.post('/admin/logout', undefined, { skipAuthRedirect: true });
    } finally {
        queryClient.clear();
    }
}
