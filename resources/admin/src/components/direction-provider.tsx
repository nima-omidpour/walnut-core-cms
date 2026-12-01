import { DirectionProvider as RadixDirectionProvider } from '@radix-ui/react-direction';
import { createContext, useContext, useEffect, useMemo, type ReactNode } from 'react';
import { useTranslation } from 'react-i18next';

export type Direction = 'rtl' | 'ltr';

type DirectionContextValue = { dir: Direction; lang: string };

const DirectionContext = createContext<DirectionContextValue>({ dir: 'rtl', lang: 'fa' });

/** Text direction for a UI language: Persian is right-to-left, everything else left-to-right. */
export function directionFor(lang: string): Direction {
    return lang === 'fa' || lang === 'ar' || lang === 'he' ? 'rtl' : 'ltr';
}

/**
 * Sets `dir` and `lang` on <html> and tells Radix (Select, Dialog, ...) which way to lay out.
 * Components themselves only use logical utilities (ms-, pe-, start-), so they follow `dir`.
 */
export function DirectionProvider({
    lang = 'fa',
    children,
}: {
    lang?: string;
    children: ReactNode;
}) {
    const dir = directionFor(lang);
    const value = useMemo(() => ({ dir, lang }), [dir, lang]);

    useEffect(() => {
        document.documentElement.dir = dir;
        document.documentElement.lang = lang;
    }, [dir, lang]);

    return (
        <DirectionContext.Provider value={value}>
            <RadixDirectionProvider dir={dir}>{children}</RadixDirectionProvider>
        </DirectionContext.Provider>
    );
}

/** DirectionProvider that follows the current UI language, so switching language flips the layout. */
export function I18nDirectionProvider({ children }: { children: ReactNode }) {
    const { i18n } = useTranslation();
    return <DirectionProvider lang={i18n.language}>{children}</DirectionProvider>;
}

export function useDirection(): DirectionContextValue {
    return useContext(DirectionContext);
}
