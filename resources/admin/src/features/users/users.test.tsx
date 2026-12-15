// @vitest-environment jsdom
import { afterEach, describe, expect, it } from 'vitest';
import { cleanup, screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { InternalAxiosRequestConfig } from 'axios';
import { http } from '../../lib/http';
import { fakeApi, type FakeReply } from '../../test/fakeApi';
import { adminUser, renderPage } from '../../test/render';
import type { RoleData, UserData } from '../../types/generated';
import UsersPage from './UsersPage';

afterEach(cleanup);

const page = <T,>(rows: T[]) => ({
    data: rows,
    meta: { current_page: 1, per_page: 25, total: rows.length, last_page: 1 },
    links: { prev: null, next: null },
});

const roles: RoleData[] = [
    {
        id: 1,
        name: 'ویراستار',
        level: 50,
        is_system: true,
        requires_two_factor: false,
        permissions: [],
        users_count: 1,
        created_at: null,
        updated_at: null,
    },
    {
        id: 2,
        name: 'نویسنده',
        level: 10,
        is_system: true,
        requires_two_factor: false,
        permissions: [],
        users_count: 0,
        created_at: null,
        updated_at: null,
    },
];

const alice: UserData = {
    id: 7,
    name: 'علی',
    email: 'ali@example.test',
    mobile: '09121234567',
    locale: 'fa',
    is_active: true,
    roles: [{ id: 1, name: 'ویراستار', level: 50 }],
    two_factor_enabled: false,
    last_login_at: null,
    created_at: null,
    updated_at: '2026-01-01T00:00:00+00:00',
};

type Write = { method: string; url: string; body: Record<string, unknown> };

/**
 * A fake admin API. `writes` collects every change. `scripted` answers the next write in order
 * (used for 423 and 422 flows); everything else gets a successful reply.
 */
function api(options: { scripted?: FakeReply[]; list?: UserData[] } = {}) {
    const writes: Write[] = [];
    const listRequests: Record<string, unknown>[] = [];
    const scripted = [...(options.scripted ?? [])];

    fakeApi(http, (config: InternalAxiosRequestConfig): FakeReply => {
        const url = config.url ?? '';
        const method = (config.method ?? 'get').toLowerCase();

        if (method === 'get' && url.endsWith('/roles')) {
            return { status: 200, data: page(roles) };
        }
        if (method === 'get' && url.endsWith('/users')) {
            listRequests.push({ ...(config.params as Record<string, unknown>) });
            return { status: 200, data: page(options.list ?? [alice]) };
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
            const next = scripted.shift();
            if (next !== undefined) {
                return next;
            }
            return { status: method === 'post' ? 201 : 200, data: { data: alice } };
        }
        return { status: 404, data: { code: 'not_found' } };
    });

    return { writes, listRequests };
}

const ALL_USER_PERMISSIONS = ['users.view', 'users.create', 'users.update', 'roles.view'];

describe('users list', () => {
    it('lists users with their roles, and asks for the default page', async () => {
        const { listRequests } = api();
        renderPage(UsersPage, { user: adminUser(ALL_USER_PERMISSIONS) });

        expect(await screen.findByText('علی')).toBeTruthy();
        expect(screen.getByText('ali@example.test')).toBeTruthy();
        expect(screen.getByText('ویراستار')).toBeTruthy();
        expect(listRequests[0]).toEqual({ 'page[number]': 1, 'page[size]': 25, sort: undefined });
    });

    it('sends the role filter as an id', async () => {
        const { listRequests } = api();
        renderPage(UsersPage, {
            user: adminUser(ALL_USER_PERMISSIONS),
            url: '/users?filter.role=2',
        });

        await screen.findByText('علی');
        expect(listRequests.at(-1)).toMatchObject({ 'filter[role]': '2' });
    });

    it('filters by status with the tabs above the table', async () => {
        const { listRequests } = api();
        const { router } = renderPage(UsersPage, { user: adminUser(ALL_USER_PERMISSIONS) });
        await screen.findByText('علی');
        const tabs = within(screen.getByRole('tablist', { name: 'وضعیت' }));
        expect(tabs.getByRole('tab', { name: 'همه' }).getAttribute('aria-selected')).toBe('true');

        await userEvent.click(tabs.getByRole('tab', { name: 'غیرفعال' }));

        await waitFor(() =>
            expect(listRequests.at(-1)).toMatchObject({ 'filter[is_active]': 'false' }),
        );
        expect(router.state.location.search).toMatchObject({ 'filter.is_active': 'false' });
        expect(tabs.getByRole('tab', { name: 'غیرفعال' }).getAttribute('aria-selected')).toBe(
            'true',
        );

        await userEvent.click(tabs.getByRole('tab', { name: 'همه' }));

        await waitFor(() => expect(listRequests.at(-1)).not.toHaveProperty('filter[is_active]'));
    });

    it('puts the page title, description and primary action in the page header', async () => {
        api();
        renderPage(UsersPage, { user: adminUser(ALL_USER_PERMISSIONS) });

        expect(await screen.findByRole('heading', { level: 1, name: 'کاربران' })).toBeTruthy();
        expect(screen.getByText('کسانی که به پنل مدیریت دسترسی دارند')).toBeTruthy();
        expect(screen.getByRole('button', { name: 'کاربر جدید' })).toBeTruthy();
    });

    it('shows the create button and the edit link only with the permissions', async () => {
        api();
        renderPage(UsersPage, { user: adminUser(['users.view']) });

        await screen.findByText('علی');
        expect(screen.queryByRole('button', { name: 'کاربر جدید' })).toBeNull();
        expect(screen.queryByRole('button', { name: 'علی' })).toBeNull();
    });

    it('offers editing to someone who may update', async () => {
        api();
        renderPage(UsersPage, { user: adminUser(['users.view', 'users.update']) });

        await userEvent.click(await screen.findByRole('button', { name: 'علی' }));

        expect(await screen.findByRole('dialog', { name: 'ویرایش کاربر' })).toBeTruthy();
    });

    it('shows a forbidden message and asks for nothing without users.view', async () => {
        const { listRequests } = api();
        renderPage(UsersPage, { user: adminUser([]) });

        expect((await screen.findByRole('alert')).textContent).toBe(
            'شما اجازه دیدن این صفحه را ندارید.',
        );
        expect(listRequests).toHaveLength(0);
    });
});

describe('create a user', () => {
    async function fillNewUser(password = 'secret123') {
        await userEvent.click(await screen.findByRole('button', { name: 'کاربر جدید' }));
        const dialog = await screen.findByRole('dialog', { name: 'کاربر جدید' });
        const form = within(dialog);
        await userEvent.type(form.getByLabelText(/^نام/), 'مریم');
        await userEvent.type(form.getByLabelText(/^ایمیل/), 'maryam@example.test');
        await userEvent.type(form.getByLabelText(/^موبایل/), '۰۹۱۲۳۴۵۶۷۸۹');
        await userEvent.click(form.getByRole('checkbox', { name: 'ویراستار' }));
        await userEvent.type(form.getByLabelText(/^گذرواژه/), password);
        return form;
    }

    it('shows each required message when the form is empty, and sends nothing', async () => {
        const { writes } = api();
        renderPage(UsersPage, { user: adminUser(ALL_USER_PERMISSIONS) });
        await userEvent.click(await screen.findByRole('button', { name: 'کاربر جدید' }));
        const form = within(await screen.findByRole('dialog', { name: 'کاربر جدید' }));

        await userEvent.click(form.getByRole('button', { name: 'ذخیره' }));

        expect(await form.findByText('نام را وارد کنید.')).toBeTruthy();
        expect(form.getByText('ایمیل را وارد کنید.')).toBeTruthy();
        expect(form.getByText('حداقل یک نقش انتخاب کنید.')).toBeTruthy();
        expect(form.getByText('گذرواژه باید حداقل ۱۲ نویسه باشد.')).toBeTruthy();
        expect(writes).toHaveLength(0);
    });

    it('rejects a mobile number that is not an Iranian mobile', async () => {
        api();
        renderPage(UsersPage, { user: adminUser(ALL_USER_PERMISSIONS) });
        await userEvent.click(await screen.findByRole('button', { name: 'کاربر جدید' }));
        const form = within(await screen.findByRole('dialog', { name: 'کاربر جدید' }));

        await userEvent.type(form.getByLabelText(/^موبایل/), '123');
        await userEvent.click(form.getByRole('button', { name: 'ذخیره' }));

        expect(await form.findByText('شماره موبایل معتبر نیست.')).toBeTruthy();
    });

    it('sends the user with Latin digits in the mobile number', async () => {
        const { writes } = api();
        renderPage(UsersPage, { user: adminUser(ALL_USER_PERMISSIONS) });
        const form = await fillNewUser();

        await userEvent.click(form.getByRole('button', { name: 'ذخیره' }));

        await waitFor(() => expect(writes).toHaveLength(1));
        expect(writes[0]).toMatchObject({
            method: 'post',
            url: expect.stringContaining('/users'),
            body: {
                name: 'مریم',
                email: 'maryam@example.test',
                mobile: '09123456789',
                locale: 'fa',
                is_active: true,
                roles: [1],
                password: 'secret123',
            },
        });
    });

    it('asks for the password again on 423, then saves', async () => {
        const { writes } = api({
            scripted: [
                { status: 423, data: { code: 'password_confirmation_required', message: 'x' } },
                { status: 204 },
                { status: 201, data: { data: alice } },
            ],
        });
        renderPage(UsersPage, { user: adminUser(ALL_USER_PERMISSIONS) });
        const form = await fillNewUser();

        await userEvent.click(form.getByRole('button', { name: 'ذخیره' }));

        const confirm = within(await screen.findByRole('dialog', { name: 'تأیید گذرواژه' }));
        await userEvent.type(confirm.getByLabelText(/^گذرواژه/), 'secret123');
        await userEvent.click(confirm.getByRole('button', { name: 'تأیید' }));

        // The confirmation itself is a POST too; only the user requests count here.
        await waitFor(() => expect(writes.filter((w) => w.url.includes('/users'))).toHaveLength(2));
        // The same request is sent again after confirmation, then the dialog closes.
        const userWrites = writes.filter((w) => w.url.includes('/users'));
        expect(userWrites[0]?.body).toEqual(userWrites[1]?.body);
        await waitFor(() =>
            expect(screen.queryByRole('dialog', { name: 'کاربر جدید' })).toBeNull(),
        );
    });

    it('does not retry when the password confirmation is cancelled', async () => {
        const { writes } = api({
            scripted: [{ status: 423, data: { code: 'password_confirmation_required' } }],
        });
        renderPage(UsersPage, { user: adminUser(ALL_USER_PERMISSIONS) });
        const form = await fillNewUser();

        await userEvent.click(form.getByRole('button', { name: 'ذخیره' }));
        await screen.findByRole('dialog', { name: 'تأیید گذرواژه' });
        await userEvent.keyboard('{Escape}');

        await waitFor(() =>
            expect(screen.queryByRole('dialog', { name: 'تأیید گذرواژه' })).toBeNull(),
        );
        expect(writes).toHaveLength(1);
        // The form is still there with what was typed, so nothing is lost.
        expect((form.getByLabelText(/^نام/) as HTMLInputElement).value).toBe('مریم');
    });

    it('puts a 422 from the server on the field it belongs to', async () => {
        api({
            scripted: [
                {
                    status: 422,
                    data: {
                        message: 'The given data was invalid.',
                        code: 'validation_failed',
                        errors: { email: ['این ایمیل قبلاً ثبت شده است.'] },
                    },
                },
            ],
        });
        renderPage(UsersPage, { user: adminUser(ALL_USER_PERMISSIONS) });
        const form = await fillNewUser();

        await userEvent.click(form.getByRole('button', { name: 'ذخیره' }));

        expect(await form.findByText('این ایمیل قبلاً ثبت شده است.')).toBeTruthy();
        expect(form.getByLabelText(/^ایمیل/).getAttribute('aria-invalid')).toBe('true');
    });
});

describe('edit a user', () => {
    it('sends back updated_at and leaves the password alone when none is typed', async () => {
        const { writes } = api();
        renderPage(UsersPage, { user: adminUser(ALL_USER_PERMISSIONS) });
        await userEvent.click(await screen.findByRole('button', { name: 'علی' }));
        const form = within(await screen.findByRole('dialog', { name: 'ویرایش کاربر' }));

        await userEvent.clear(form.getByLabelText(/^نام/));
        await userEvent.type(form.getByLabelText(/^نام/), 'علی رضا');
        await userEvent.click(form.getByRole('button', { name: 'ذخیره' }));

        await waitFor(() => expect(writes).toHaveLength(1));
        expect(writes[0]?.method).toBe('patch');
        expect(writes[0]?.url).toContain('/users/7');
        expect(writes[0]?.body).toMatchObject({
            name: 'علی رضا',
            roles: [1],
            updated_at: '2026-01-01T00:00:00+00:00',
        });
        expect(writes[0]?.body).not.toHaveProperty('password');
    });

    it('sends a new password only when one is typed', async () => {
        const { writes } = api();
        renderPage(UsersPage, { user: adminUser(ALL_USER_PERMISSIONS) });
        await userEvent.click(await screen.findByRole('button', { name: 'علی' }));
        const form = within(await screen.findByRole('dialog', { name: 'ویرایش کاربر' }));

        await userEvent.type(form.getByLabelText(/^گذرواژه جدید/), 'another-pass');
        await userEvent.click(form.getByRole('button', { name: 'ذخیره' }));

        await waitFor(() => expect(writes).toHaveLength(1));
        expect(writes[0]?.body).toMatchObject({ password: 'another-pass' });
    });

    it('shows the server message when someone else saved in between (409)', async () => {
        api({
            scripted: [
                {
                    status: 409,
                    data: { code: 'edit_conflict', message: 'این کاربر همزمان تغییر کرده است.' },
                },
            ],
        });
        renderPage(UsersPage, { user: adminUser(ALL_USER_PERMISSIONS) });
        await userEvent.click(await screen.findByRole('button', { name: 'علی' }));
        const form = within(await screen.findByRole('dialog', { name: 'ویرایش کاربر' }));

        await userEvent.click(form.getByRole('button', { name: 'ذخیره' }));

        expect((await form.findByRole('alert')).textContent).toBe(
            'این کاربر همزمان تغییر کرده است.',
        );
    });
});
