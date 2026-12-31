import i18n, { type FormatterModule } from 'i18next';
import { initReactI18next } from 'react-i18next';
import { displayDigits } from '../lib/digits';
import { en } from './locales/en';
import { fa } from './locales/fa';

export const SUPPORTED_LANGUAGES = ['fa', 'en'] as const;
export type Language = (typeof SUPPORTED_LANGUAGES)[number];
export const DEFAULT_LANGUAGE: Language = 'fa';
export const LANGUAGE_STORAGE_KEY = 'walnut-admin-language';

/** Maps a locale such as `fa_IR` or `en-US` to a supported language, or null. */
export function toSupportedLanguage(locale: string | null | undefined): Language | null {
    const base = locale?.toLowerCase().split(/[-_]/)[0];
    return SUPPORTED_LANGUAGES.find((language) => language === base) ?? null;
}

function savedLanguage(): Language {
    try {
        return (
            toSupportedLanguage(window.localStorage.getItem(LANGUAGE_STORAGE_KEY)) ??
            DEFAULT_LANGUAGE
        );
    } catch {
        return DEFAULT_LANGUAGE;
    }
}

/** Switches the UI language and remembers it. Unknown locales are ignored. */
export async function setLanguage(locale: string): Promise<void> {
    const language = toSupportedLanguage(locale);
    if (language === null || language === i18n.language) {
        return;
    }
    try {
        window.localStorage.setItem(LANGUAGE_STORAGE_KEY, language);
    } catch {
        // Private mode: the choice lasts until the page closes.
    }
    await i18n.changeLanguage(language);
}

/**
 * A number put into a text gets the digits of the language: "۳ مورد", not "3 مورد". It replaces
 * i18next's own formatter, so formats inside texts (`{{x, number}}`) are not available.
 */
const digits: FormatterModule = {
    type: 'formatter',
    init: () => undefined,
    add: () => undefined,
    addCached: () => undefined,
    format: (value: unknown, _format, lng) =>
        typeof value === 'number'
            ? displayDigits(value, lng ?? DEFAULT_LANGUAGE)
            : (value as string),
};

void i18n
    .use(digits)
    .use(initReactI18next)
    .init({
        resources: { fa: { translation: fa }, en: { translation: en } },
        lng: savedLanguage(),
        // A key missing from English shows the Persian text; a key missing everywhere shows the key.
        fallbackLng: DEFAULT_LANGUAGE,
        supportedLngs: [...SUPPORTED_LANGUAGES],
        initAsync: false,
        returnNull: false,
        interpolation: {
            // React already escapes what it renders.
            escapeValue: false,
            alwaysFormat: true,
        },
    });

export default i18n;
