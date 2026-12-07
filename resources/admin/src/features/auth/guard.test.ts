// @vitest-environment jsdom
import { QueryClient } from '@tanstack/react-query';
import { describe, expect, it } from 'vitest';
import { http } from '../../lib/http';
import { fakeApi } from '../../test/fakeApi';
import type { CurrentUserData } from '../../types/generated';
import { requireAuth, requireGuest } from './api';

const user: CurrentUserData = {
    id: 1,
    name: 'مدیر',
    email: 'a@example.test',
    mobile: null,
    locale: 'fa',
    roles: ['super_admin'],
    permissions: ['users.view'],
    two_factor: { enabled: false, required: false, recovery_codes_left: 0 },
};

const newClient = () => new QueryClient({ defaultOptions: { queries: { retry: false } } });

describe('auth guard', () => {
    it('redirects a guest to the login screen', async () => {
        fakeApi(http, () => ({ status: 401, data: { code: 'unauthenticated' } }));

        await expect(requireAuth(newClient())).rejects.toMatchObject({ options: { to: '/login' } });
    });

    it('lets a signed-in user through and returns them', async () => {
        fakeApi(http, () => ({ status: 200, data: { data: user } }));

        await expect(requireAuth(newClient())).resolves.toEqual(user);
    });

    it('does not swallow server errors as "signed out"', async () => {
        fakeApi(http, () => ({ status: 500, data: { code: 'server_error' } }));

        await expect(requireAuth(newClient())).rejects.toMatchObject({ response: { status: 500 } });
    });

    it('sends someone who is already signed in away from the login screen', async () => {
        fakeApi(http, () => ({ status: 200, data: { data: user } }));

        await expect(requireGuest(newClient())).rejects.toMatchObject({ options: { to: '/' } });
    });

    it('shows the login screen to a guest', async () => {
        fakeApi(http, () => ({ status: 401 }));

        await expect(requireGuest(newClient())).resolves.toBeUndefined();
    });
});
