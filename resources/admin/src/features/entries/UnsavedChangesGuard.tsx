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
 * Stops the user from leaving a screen with unsaved changes: navigating inside the admin asks
 * first, and closing or reloading the tab gets the browser's own warning.
 */
export function UnsavedChangesGuard({
    when,
    inEditor = false,
}: {
    when: boolean;
    /** The entry editor's own wording. */
    inEditor?: boolean;
}) {
    const { t } = useTranslation();
    const blocker = useBlocker({
        shouldBlockFn: () => when,
        enableBeforeUnload: () => when,
        withResolver: true,
    });

    return (
        <Dialog
            open={blocker.status === 'blocked'}
            onOpenChange={(open) => {
                if (!open) {
                    blocker.reset?.();
                }
            }}
        >
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{t('editor.leave.title')}</DialogTitle>
                    <DialogDescription>{t('editor.leave.description')}</DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button variant="outline" onClick={() => blocker.reset?.()}>
                        {t(inEditor ? 'editor.leave.stay' : 'editor.leave.stayHere')}
                    </Button>
                    <Button variant="destructive" onClick={() => blocker.proceed?.()}>
                        {t('editor.leave.leave')}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
