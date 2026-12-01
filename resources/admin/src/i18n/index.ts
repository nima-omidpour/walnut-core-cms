import i18n from 'i18next';
import { initReactI18next } from 'react-i18next';
import { z } from 'zod';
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

/** Zod's built-in messages follow the UI language (schemas can still give their own). */
function applyZodLocale(language: string): void {
    z.config(language === 'fa' ? z.locales.fa() : z.locales.en());
}

i18n.on('languageChanged', applyZodLocale);

void i18n.use(initReactI18next).init({
    resources: { fa: { translation: fa }, en: { translation: en } },
    lng: savedLanguage(),
    // A key missing from English shows the Persian text; a key missing everywhere shows the key.
    fallbackLng: DEFAULT_LANGUAGE,
    supportedLngs: [...SUPPORTED_LANGUAGES],
    initAsync: false,
    returnNull: false,
    // React already escapes what it renders.
    interpolation: { escapeValue: false },
});

export default i18n;
