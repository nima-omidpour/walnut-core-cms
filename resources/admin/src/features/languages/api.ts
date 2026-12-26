import { queryOptions, useQuery } from '@tanstack/react-query';
import { API_BASE, http } from '../../lib/http';
import type { ApiItem } from '../../types/api';
import type { LanguageData, Locale } from '../../types/generated';

export const LANGUAGES_KEY = ['languages'] as const;

// The main language, for languagePrefix(). Filled when the languages load.
let mainLanguage: Locale | null = null;

/** The public site's languages (ADR 0020), the main one first. */
export const languagesQuery = queryOptions({
    queryKey: LANGUAGES_KEY,
    queryFn: async (): Promise<LanguageData[]> => {
        const languages = (await http.get<ApiItem<LanguageData[]>>(`${API_BASE}/languages`)).data
            .data;
        mainLanguage = languages.find((language) => language.main)?.code ?? null;
        return languages;
    },
    staleTime: Infinity,
});

/**
 * The languages of a site that has more than one, otherwise an empty list: screens then show
 * nothing about languages at all.
 */
export function useSiteLanguages(): LanguageData[] {
    const { data } = useQuery(languagesQuery);
    return data !== undefined && data.length > 1 ? data : [];
}

/** What public paths in a language start with: nothing for the main one, else `/ar`. */
export function languagePrefix(locale: Locale | undefined): string {
    return locale === undefined || mainLanguage === null || locale === mainLanguage
        ? ''
        : `/${locale}`;
}
