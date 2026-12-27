import { Link } from '@tanstack/react-router';
import { Languages, Plus } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { Button } from '../../components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '../../components/ui/select';
import type {
    EntryData,
    LanguageData,
    Locale,
    TranslationOverviewData,
} from '../../types/generated';
import { EntryStatusBadge } from './EntryStatusBadge';
import { TranslationStatus } from './TranslationStatus';
import { isTranslating } from './use-translations';

/**
 * The entry's language and its translations (ADR 0020). A new entry chooses its language; after
 * the first save it is fixed, and the other languages link to their own entry or start one. When
 * the translation service is set up they can be translated automatically (ADR 0021).
 */
export function LanguageSection({
    entry,
    languages,
    locale,
    canTranslate,
    busy,
    onLocaleChange,
    onTranslate,
    overview,
    canSetUp,
    onAutomatic,
    onMarkCurrent,
}: {
    entry: EntryData | null;
    languages: LanguageData[];
    locale: Locale;
    canTranslate: boolean;
    busy: boolean;
    onLocaleChange: (locale: Locale) => void;
    onTranslate: (locale: Locale) => void;
    /** Undefined while it loads. */
    overview: TranslationOverviewData | undefined;
    /** The user may open the translation settings. */
    canSetUp: boolean;
    onAutomatic: (locales: Locale[]) => void;
    onMarkCurrent: () => void;
}) {
    const { t } = useTranslation();

    if (entry === null) {
        return (
            <>
                <Select value={locale} onValueChange={(value) => onLocaleChange(value as Locale)}>
                    <SelectTrigger aria-label={t('editor.language.title')}>
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        {languages.map((language) => (
                            <SelectItem key={language.code} value={language.code}>
                                {language.label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
                <p className="text-xs text-muted-foreground">{t('editor.language.newHint')}</p>
            </>
        );
    }

    const automatic = canTranslate && overview?.automatic === true && overview.source_id !== null;
    // Languages the service has something to do for: not written yet, or behind.
    const waiting = languages.filter((language) => {
        const translation = entry.translations.find((item) => item.locale === language.code);
        const state = overview?.translations.find((item) => item.locale === language.code);
        return (
            !language.main &&
            translation?.trashed !== true &&
            !isTranslating(state) &&
            state?.status !== 'ready' &&
            (state === undefined || state.outdated || !state.translated)
        );
    });

    return (
        <div className="space-y-3">
            <ul className="space-y-2 text-sm">
                {languages.map((language) => {
                    const translation = entry.translations.find(
                        (item) => item.locale === language.code,
                    );
                    const state = overview?.translations.find(
                        (item) => item.locale === language.code,
                    );
                    const isOpen = language.code === entry.locale;
                    return (
                        <li key={language.code} className="space-y-1.5">
                            <div className="flex min-h-9 items-center justify-between gap-2">
                                <span lang={language.code}>{language.label}</span>
                                {isOpen ? (
                                    <span className="text-muted-foreground">
                                        {t('editor.language.current')}
                                    </span>
                                ) : translation !== undefined ? (
                                    <span className="flex items-center gap-2">
                                        {translation.trashed ? (
                                            <span className="text-muted-foreground">
                                                {t('editor.language.trashed')}
                                            </span>
                                        ) : (
                                            <EntryStatusBadge status={translation.status} />
                                        )}
                                        <Link
                                            to="/entries/$entryId"
                                            params={{ entryId: String(translation.id) }}
                                            className="text-primary underline-offset-4 hover:underline"
                                            aria-label={t('editor.language.open', {
                                                language: language.label,
                                            })}
                                        >
                                            {t('editor.language.edit')}
                                        </Link>
                                    </span>
                                ) : canTranslate ? (
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        disabled={busy}
                                        aria-label={t('editor.language.addIn', {
                                            language: language.label,
                                        })}
                                        onClick={() => onTranslate(language.code)}
                                    >
                                        <Plus className="size-4" aria-hidden="true" />
                                        {t('editor.language.add')}
                                    </Button>
                                ) : (
                                    <span className="text-muted-foreground">
                                        {t('editor.language.missing')}
                                    </span>
                                )}
                            </div>
                            {state !== undefined && translation?.trashed !== true && (
                                <TranslationStatus
                                    state={state}
                                    language={language.label}
                                    automatic={automatic}
                                    isOpen={isOpen && entry.abilities.update}
                                    busy={busy}
                                    onTranslate={() => onAutomatic([language.code])}
                                    onMarkCurrent={onMarkCurrent}
                                />
                            )}
                        </li>
                    );
                })}
            </ul>
            {automatic && waiting.length > 0 && (
                <Button
                    variant="outline"
                    size="sm"
                    className="w-full"
                    disabled={busy}
                    onClick={() => onAutomatic(waiting.map((language) => language.code))}
                >
                    <Languages className="size-4" aria-hidden="true" />
                    {t('editor.translation.translateAll')}
                </Button>
            )}
            {automatic && (
                <p className="text-xs text-muted-foreground">{t('editor.translation.hint')}</p>
            )}
            {overview?.automatic === false && canSetUp && (
                <p className="text-xs text-muted-foreground">
                    {t('editor.translation.notSetUp')}{' '}
                    <Link
                        to="/settings"
                        className="text-primary underline-offset-4 hover:underline"
                    >
                        {t('editor.translation.setUp')}
                    </Link>
                </p>
            )}
        </div>
    );
}
