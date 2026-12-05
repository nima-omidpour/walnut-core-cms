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
import { formatDate } from '../../lib/jalali';
import type { EntryData } from '../../types/generated';

/** What "Publish…" will do for this entry and user. */
export type PublishPlan = 'now' | 'schedule' | 'submit' | 'update';

/**
 * Publishing rules (docs/03): a published entry is updated in place; a user without publish
 * rights submits a draft for review; otherwise a future date schedules and anything else
 * publishes now.
 */
export function publishPlan(
    entry: EntryData | null,
    publishedAt: string | null,
    canPublish: boolean,
    now: Date = new Date(),
): PublishPlan {
    const status = entry?.status ?? 'draft';
    if (!canPublish) {
        return status === 'draft' ? 'submit' : 'update';
    }
    if (status === 'published') {
        return 'update';
    }
    if (publishedAt !== null && new Date(publishedAt).getTime() > now.getTime()) {
        return 'schedule';
    }
    return 'now';
}

export function PublishDialog({
    open,
    onOpenChange,
    plan,
    publishedAt,
    busy,
    onConfirm,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    plan: PublishPlan;
    publishedAt: string | null;
    busy: boolean;
    onConfirm: () => void;
}) {
    const { t, i18n } = useTranslation();
    const date =
        publishedAt === null ? '' : formatDate(publishedAt, i18n.language, { withTime: true });

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{t(`editor.publish.${plan}.title`)}</DialogTitle>
                    <DialogDescription>
                        {t(`editor.publish.${plan}.description`, { date })}
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button variant="outline" onClick={() => onOpenChange(false)}>
                        {t('editor.cancel')}
                    </Button>
                    <Button onClick={onConfirm} disabled={busy}>
                        {t(`editor.publish.${plan}.confirm`)}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
