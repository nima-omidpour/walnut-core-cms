import { useBlocker } from '@tanstack/react-router';
import { useTranslation } from 'react-i18next';
import { Button } from '../../components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '../../components/ui/dialog';

/**
 * Asks whether an outdated translation is up to date now (ADR 0021): right after a save (`ask`),
 * or when the person leaves a draft that was saved by itself (`askOnLeave`). Closing the question
 * without an answer keeps the mark after a save, and stays in the editor on leaving.
 */
export function UpToDateQuestion({
    ask,
    askOnLeave,
    mainLanguage,
    busy,
    onConfirm,
    onAnswered,
}: {
    ask: boolean;
    askOnLeave: boolean;
    /** The main language's name, whose text changed. */
    mainLanguage: string;
    busy: boolean;
    /** Marks the translation as up to date; false when that failed, and the question stays. */
    onConfirm: () => Promise<boolean>;
    onAnswered: () => void;
}) {
    const { t } = useTranslation();
    const blocker = useBlocker({
        shouldBlockFn: () => askOnLeave,
        // Everything is saved, so closing the tab needs no warning.
        enableBeforeUnload: false,
        withResolver: true,
    });
    const leaving = blocker.status === 'blocked';

    function answered() {
        onAnswered();
        blocker.proceed?.();
    }

    return (
        <Dialog
            open={ask || leaving}
            onOpenChange={(open) => {
                if (open) {
                    return;
                }
                if (leaving) {
                    blocker.reset();
                } else {
                    onAnswered();
                }
            }}
        >
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{t('editor.translation.ask.title')}</DialogTitle>
                    <DialogDescription>
                        {t('editor.translation.ask.description', { language: mainLanguage })}
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button variant="outline" disabled={busy} onClick={answered}>
                        {t('editor.translation.ask.no')}
                    </Button>
                    <Button
                        disabled={busy}
                        onClick={() => void onConfirm().then((done) => done && answered())}
                    >
                        {t('editor.translation.ask.yes')}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
