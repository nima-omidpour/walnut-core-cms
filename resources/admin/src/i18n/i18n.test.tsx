// @vitest-environment jsdom
import { act, cleanup, render, screen } from '@testing-library/react';
import { useTranslation } from 'react-i18next';
import { afterEach, describe, expect, it } from 'vitest';
import { I18nDirectionProvider } from '../components/direction-provider';
import i18n, { LANGUAGE_STORAGE_KEY, setLanguage, toSupportedLanguage } from './index';
import { en } from './locales/en';
import { fa } from './locales/fa';

afterEach(async () => {
    cleanup();
    await i18n.changeLanguage('fa');
    window.localStorage.clear();
    document.documentElement.removeAttribute('dir');
});

function keys(object: Record<string, unknown>, prefix = ''): string[] {
    return Object.entries(object).flatMap(([key, value]) =>
        typeof value === 'object' && value !== null && !Array.isArray(value)
            ? keys(value as Record<string, unknown>, `${prefix}${key}.`)
            : [`${prefix}${key}`],
    );
}

describe('i18n', () => {
    it('starts in Persian', () => {
        expect(i18n.t('nav.users')).toBe('کاربران');
        expect(i18n.language).toBe('fa');
    });

    it('translates to English', async () => {
        await setLanguage('en');

        expect(i18n.t('nav.users')).toBe('Users');
    });

    it('has every Persian key in English too, so nothing falls back by accident', () => {
        expect(keys(en).sort()).toEqual(keys(fa).sort());
    });

    it('falls back to Persian when English lacks a key', async () => {
        i18n.addResource('fa', 'translation', 'test.onlyPersian', 'فقط فارسی');
        await setLanguage('en');

        expect(i18n.t('test.onlyPersian')).toBe('فقط فارسی');
    });

    it('shows the key itself when no language has it', () => {
        expect(i18n.t('test.nowhere')).toBe('test.nowhere');
    });

    it('maps locales to supported languages', () => {
        expect(toSupportedLanguage('fa_IR')).toBe('fa');
        expect(toSupportedLanguage('en-US')).toBe('en');
        expect(toSupportedLanguage('EN')).toBe('en');
        expect(toSupportedLanguage('de')).toBeNull();
        expect(toSupportedLanguage(null)).toBeNull();
    });

    it('ignores unsupported languages', async () => {
        await setLanguage('de');

        expect(i18n.language).toBe('fa');
    });

    it('remembers the chosen language', async () => {
        await setLanguage('en');

        expect(window.localStorage.getItem(LANGUAGE_STORAGE_KEY)).toBe('en');
    });

    it('flips the page direction with the language', async () => {
        function Title() {
            const { t } = useTranslation();
            return <h1>{t('nav.dashboard')}</h1>;
        }
        render(
            <I18nDirectionProvider>
                <Title />
            </I18nDirectionProvider>,
        );
        expect(document.documentElement.dir).toBe('rtl');
        expect(screen.getByRole('heading').textContent).toBe('داشبورد');

        await act(async () => {
            await setLanguage('en');
        });

        expect(document.documentElement.dir).toBe('ltr');
        expect(screen.getByRole('heading').textContent).toBe('Dashboard');
    });
});
