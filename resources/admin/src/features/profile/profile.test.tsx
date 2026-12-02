// @vitest-environment jsdom
import { afterEach, describe, expect, it } from 'vitest';
import { cleanup, screen } from '@testing-library/react';
import { adminUser, renderPage } from '../../test/render';
import i18n from '../../i18n';
import { can } from '../auth/current-user';
import ProfilePage from './ProfilePage';

afterEach(async () => {
    cleanup();
    await i18n.changeLanguage('fa');
    window.localStorage.clear();
});

describe('profile page', () => {
    it('shows the signed-in person’s details and roles', async () => {
        renderPage(ProfilePage, { user: adminUser(['users.view']) });

        expect(await screen.findByRole('heading', { name: 'پروفایل من' })).toBeTruthy();
        expect(screen.getByText('نیما')).toBeTruthy();
        expect(screen.getByText('nima@example.test')).toBeTruthy();
        expect(screen.getByText('۰۹۱۲۱۲۳۴۵۶۷')).toBeTruthy();
        expect(screen.getByText('ویراستار')).toBeTruthy();
    });

    it('shows the interface language and says where it is saved', async () => {
        renderPage(ProfilePage, { user: adminUser([]) });

        expect(await screen.findByRole('combobox', { name: 'زبان رابط' })).toBeTruthy();
        expect(screen.getByText('این انتخاب فقط در همین مرورگر ذخیره می‌شود.')).toBeTruthy();
    });

    it('shows a dash for a missing mobile number and for no roles', async () => {
        renderPage(ProfilePage, { user: { ...adminUser([]), mobile: null, roles: [] } });

        await screen.findByRole('heading', { name: 'پروفایل من' });
        expect(screen.getAllByText('—')).toHaveLength(2);
    });
});

describe('permission checks in the UI', () => {
    it('reads a permission from the signed-in user', () => {
        const user = adminUser(['users.view']);

        expect(can(user, 'users.view')).toBe(true);
        expect(can(user, 'users.delete')).toBe(false);
    });

    it('denies everything while the user is not loaded', () => {
        expect(can(undefined, 'users.view')).toBe(false);
    });
});
