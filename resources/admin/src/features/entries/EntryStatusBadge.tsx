import { useTranslation } from 'react-i18next';
import { cn } from '../../lib/utils';
import type { EntryStatus } from '../../types/generated';

// docs/05: published teal, draft neutral, waiting for review amber, scheduled blue.
const tone: Record<EntryStatus, string> = {
    published: 'bg-highlight text-highlight-foreground',
    draft: 'bg-muted text-secondary-foreground',
    pending: 'bg-warning text-warning-foreground',
    scheduled: 'bg-info text-info-foreground',
};

export function EntryStatusBadge({
    status,
    className,
}: {
    status: EntryStatus | 'new';
    className?: string;
}) {
    const { t } = useTranslation();

    return (
        <span
            className={cn(
                'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium',
                tone[status === 'new' ? 'draft' : status],
                className,
            )}
        >
            {t(`entries.status.${status}`)}
        </span>
    );
}
