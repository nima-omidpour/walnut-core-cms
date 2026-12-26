import { Link } from '@tanstack/react-router';
import { Plus } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { Button } from '../../components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '../../components/ui/select';
import type { EntryData, LanguageData, Locale } from '../../types/generated';
import { EntryStatusBadge } from './EntryStatusBadge';

/**
 * The entry's language and its translations (ADR 0020). A new entry chooses its language; after
 * the first save it is fixed, and the other languages link to their own entry or start one.
 */
export function LanguageSection({
    entry,
    languages,
    locale,
    canTranslate,
    busy,
    onLocaleChange,
    onTranslate,
}: {
    entry: EntryData | null;
    languages: LanguageData[];
    locale: Locale;
    canTranslate: boolean;
    busy: boolean;
    onLocaleChange: (locale: Locale) => void;
    onTranslate: (locale: Locale) => void;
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

    return (
        <ul className="space-y-2 text-sm">
            {languages.map((language) => {
                const translation = entry.translations.find(
                    (item) => item.locale === language.code,
                );
                return (
                    <li
                        key={language.code}
                        className="flex min-h-9 items-center justify-between gap-2"
                    >
                        <span lang={language.code}>{language.label}</span>
                        {language.code === entry.locale ? (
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
                    </li>
                );
            })}
        </ul>
    );
}
