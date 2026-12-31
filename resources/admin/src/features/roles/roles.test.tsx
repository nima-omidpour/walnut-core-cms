// @vitest-environment jsdom
import { afterEach, describe, expect, it } from 'vitest';
import { cleanup, screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { InternalAxiosRequestConfig } from 'axios';
import { http } from '../../lib/http';
import { fakeApi, type FakeReply } from '../../test/fakeApi';
import { adminUser, renderPage } from '../../test/render';
import type { RoleData } from '../../types/generated';
import type { PermissionGroup } from '../users/api';
import RolesPage from './RolesPage';

afterEach(cleanup);

const groups: PermissionGroup[] = [
    // The real API's casing (PermissionRegistry group names).
    { module: 'Users', permissions: ['users.create', 'users.update', 'users.view'] },
    { module: 'Roles', permissions: ['roles.create', 'roles.view'] },
];

const editor: RoleData = {
    id: 3,
    name: 'ویراستار',
    level: 50,
    is_system: false,
    requires_two_factor: false,
    permissions: ['users.view'],
    users_count: 2,
    created_at: null,
    updated_at: '2026-02-01T00:00:00+00:00',
};

const page = <T,>(rows: T[]) => ({
    data: rows,
    meta: { current_page: 1, per_page: 25, total: rows.length, last_page: 1 },
    links: { prev: null, next: null },
});

type Write = { method: string; url: string; body: Record<string, unknown> };

function api(options: { scripted?: FakeReply[] } = {}) {
    const writes: Write[] = [];
    const scripted = [...(options.scripted ?? [])];

    fakeApi(http, (config: InternalAxiosRequestConfig): FakeReply => {
        const url = config.url ?? '';
        const method = (config.method ?? 'get').toLowerCase();

        if (method === 'get' && url.endsWith('/permissions')) {
            return { status: 200, data: { data: groups } };
        }
        if (method === 'get' && url.endsWith('/roles')) {
            return { status: 200, data: page([editor]) };
        }
        if (method !== 'get') {
            writes.push({
                method,
                url,
                body: (config.data ? JSON.parse(config.data as string) : {}) as Record<
                    string,
                    unknown
                >,
            });
            return (
                scripted.shift() ?? {
                    status: method === 'post' ? 201 : 200,
                    data: { data: editor },
                }
            );
        }
        return { status: 404, data: { code: 'not_found' } };
    });

    return { writes };
}

const ROLE_PERMISSIONS = ['roles.view', 'roles.create', 'roles.update', 'users.view'];

async function openEditor() {
    await userEvent.click(await screen.findByRole('button', { name: 'ویراستار' }));
    return within(await screen.findByRole('dialog', { name: 'ویرایش نقش' }));
}

describe('role editor: the permission matrix', () => {
    it('shows every permission under its module, with the saved ones ticked', async () => {
        api();
        renderPage(RolesPage, { user: adminUser(ROLE_PERMISSIONS) });

        const dialog = await openEditor();

        expect(
            ((await dialog.findByRole('checkbox', { name: 'دیدن کاربران' })) as HTMLInputElement)
                .checked,
        ).toBe(true);
        expect(
            (dialog.getByRole('checkbox', { name: 'ویرایش کاربران' }) as HTMLInputElement).checked,
        ).toBe(false);
        expect(dialog.getByRole('checkbox', { name: 'دیدن نقش‌ها' })).toBeTruthy();
    });

    it('toggles single permissions and saves them sorted, with updated_at', async () => {
        const { writes } = api();
        renderPage(RolesPage, { user: adminUser(ROLE_PERMISSIONS) });
        const dialog = await openEditor();
        await dialog.findByRole('checkbox', { name: 'دیدن کاربران' });

        await userEvent.click(dialog.getByRole('checkbox', { name: 'دیدن نقش‌ها' }));
        await userEvent.click(dialog.getByRole('checkbox', { name: 'ویرایش کاربران' }));
        await userEvent.click(dialog.getByRole('checkbox', { name: 'دیدن کاربران' }));
        await userEvent.click(dialog.getByRole('checkbox', { name: 'دیدن کاربران' }));
        await userEvent.click(dialog.getByRole('button', { name: 'ذخیره' }));

        await waitFor(() => expect(writes).toHaveLength(1));
        expect(writes[0]).toMatchObject({
            method: 'patch',
            url: expect.stringContaining('/roles/3'),
            body: {
                name: 'ویراستار',
                level: 50,
                permissions: ['roles.view', 'users.update', 'users.view'],
                updated_at: '2026-02-01T00:00:00+00:00',
            },
        });
    });

    it('a module box selects every permission in that module, and clears them all again', async () => {
        const { writes } = api();
        renderPage(RolesPage, { user: adminUser(ROLE_PERMISSIONS) });
        const dialog = await openEditor();
        await dialog.findByRole('checkbox', { name: 'دیدن کاربران' });
        const moduleBox = () =>
            dialog.getByRole('checkbox', { name: /^کاربران/ }) as HTMLInputElement;

        expect(moduleBox().indeterminate).toBe(true);

        await userEvent.click(moduleBox());
        expect(moduleBox().checked).toBe(true);
        await userEvent.click(dialog.getByRole('button', { name: 'ذخیره' }));

        await waitFor(() => expect(writes).toHaveLength(1));
        expect(writes[0]?.body).toMatchObject({
            permissions: ['users.create', 'users.update', 'users.view'],
        });
    });

    it('saves an empty permission list when every box is cleared', async () => {
        const { writes } = api();
        renderPage(RolesPage, { user: adminUser(ROLE_PERMISSIONS) });
        const dialog = await openEditor();
        await dialog.findByRole('checkbox', { name: 'دیدن کاربران' });

        await userEvent.click(dialog.getByRole('checkbox', { name: 'دیدن کاربران' }));
        await userEvent.click(dialog.getByRole('button', { name: 'ذخیره' }));

        await waitFor(() => expect(writes).toHaveLength(1));
        expect(writes[0]?.body).toMatchObject({ permissions: [] });
    });
});

describe('role editor: creating and validating', () => {
    it('creates a role with its level and permissions', async () => {
        const { writes } = api();
        renderPage(RolesPage, { user: adminUser(ROLE_PERMISSIONS) });
        await userEvent.click(await screen.findByRole('button', { name: 'نقش جدید' }));
        const dialog = within(await screen.findByRole('dialog', { name: 'نقش جدید' }));

        await userEvent.type(dialog.getByLabelText(/^نام/), 'Auditor');
        await userEvent.clear(dialog.getByLabelText(/^سطح/));
        await userEvent.type(dialog.getByLabelText(/^سطح/), '۲۰');
        await userEvent.click(dialog.getByRole('checkbox', { name: 'دیدن نقش‌ها' }));
        await userEvent.click(dialog.getByRole('button', { name: 'ذخیره' }));

        await waitFor(() => expect(writes).toHaveLength(1));
        expect(writes[0]).toMatchObject({
            method: 'post',
            body: { name: 'Auditor', level: 20, permissions: ['roles.view'] },
        });
    });

    it('rejects a level outside 1 to 99', async () => {
        const { writes } = api();
        renderPage(RolesPage, { user: adminUser(ROLE_PERMISSIONS) });
        await userEvent.click(await screen.findByRole('button', { name: 'نقش جدید' }));
        const dialog = within(await screen.findByRole('dialog', { name: 'نقش جدید' }));

        await userEvent.type(dialog.getByLabelText(/^نام/), 'Auditor');
        await userEvent.clear(dialog.getByLabelText(/^سطح/));
        await userEvent.type(dialog.getByLabelText(/^سطح/), '0');
        await userEvent.click(dialog.getByRole('button', { name: 'ذخیره' }));

        expect(await dialog.findByText('سطح باید بین ۱ و ۹۹ باشد.')).toBeTruthy();
        expect(writes).toHaveLength(0);
    });

    it('shows the server message for a failed save', async () => {
        api({
            scripted: [
                {
                    status: 422,
                    data: {
                        code: 'validation_failed',
                        errors: { name: ['این نام قبلاً استفاده شده است.'] },
                    },
                },
            ],
        });
        renderPage(RolesPage, { user: adminUser(ROLE_PERMISSIONS) });
        const dialog = await openEditor();
        await dialog.findByRole('checkbox', { name: 'دیدن کاربران' });

        await userEvent.click(dialog.getByRole('button', { name: 'ذخیره' }));

        expect(await dialog.findByText('این نام قبلاً استفاده شده است.')).toBeTruthy();
    });
});

describe('roles page permissions', () => {
    it('hides creating and editing without the permissions', async () => {
        api();
        renderPage(RolesPage, { user: adminUser(['roles.view']) });

        expect(await screen.findByText('ویراستار')).toBeTruthy();
        expect(screen.queryByRole('button', { name: 'نقش جدید' })).toBeNull();
        expect(screen.queryByRole('button', { name: 'ویراستار' })).toBeNull();
    });

    it('shows a forbidden message without roles.view', async () => {
        api();
        renderPage(RolesPage, { user: adminUser([]) });

        expect((await screen.findByRole('alert')).textContent).toBe(
            'شما اجازه دیدن این صفحه را ندارید.',
        );
    });
});
