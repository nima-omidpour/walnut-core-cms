import { Check, Languages, LoaderCircle } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { Button } from '../../components/ui/button';
import type { TranslationStateData } from '../../types/generated';
import { isTranslating } from './use-translations';

/** On a translation; on a main-language entry, `languages` names the translations that lag behind. */
export function OutdatedBadge({ languages }: { languages?: string[] }) {
    const { t } = useTranslation();
    return (
        <span className="inline-flex items-center rounded-full bg-warning px-2 py-0.5 text-xs font-medium text-warning-foreground">
            {languages === undefined
                ? t('editor.translation.outdated')
                : t('entries.list.outdatedTranslations', { languages: languages.join('، ') })}
        </span>
    );
}

/** Under a language's row: whether its texts lag behind, and what can be done about it. */
export function TranslationStatus({
    state,
    language,
    automatic,
    isOpen,
    busy,
    onTranslate,
    onMarkCurrent,
}: {
    state: TranslationStateData;
    language: string;
    /** The translation service is set up and the user may use it. */
    automatic: boolean;
    /** This translation is the entry being edited. */
    isOpen: boolean;
    busy: boolean;
    onTranslate: () => void;
    onMarkCurrent: () => void;
}) {
    const { t } = useTranslation();

    if (isTranslating(state)) {
        return (
            <p role="status" className="flex items-center gap-1.5 text-xs text-muted-foreground">
                <LoaderCircle
                    className="size-3.5 animate-spin motion-reduce:animate-none"
                    aria-hidden="true"
                />
                {t('editor.translation.running')}
            </p>
        );
    }
    if (state.status === 'ready') {
        return <p className="text-xs text-muted-foreground">{t('editor.translation.ready')}</p>;
    }

    const offersTranslation =
        automatic && (state.outdated || state.status === 'failed' || !state.translated);
    if (!state.outdated && state.error === null && !offersTranslation) {
        return null;
    }

    return (
        <div className="space-y-1.5">
            {state.outdated && <OutdatedBadge />}
            {state.error !== null && (
                <p role="alert" className="text-xs text-destructive">
                    {state.error}
                </p>
            )}
            <div className="flex flex-wrap gap-1.5">
                {offersTranslation && (
                    <Button
                        variant="outline"
                        size="sm"
                        disabled={busy}
                        aria-label={t('editor.translation.translateIn', { language })}
                        onClick={onTranslate}
                    >
                        <Languages className="size-4" aria-hidden="true" />
                        {t(
                            state.outdated && state.translated
                                ? 'editor.translation.update'
                                : 'editor.translation.translate',
                        )}
                    </Button>
                )}
                {state.outdated && isOpen && (
                    <Button variant="ghost" size="sm" disabled={busy} onClick={onMarkCurrent}>
                        <Check className="size-4" aria-hidden="true" />
                        {t('editor.translation.markCurrent')}
                    </Button>
                )}
            </div>
        </div>
    );
}
