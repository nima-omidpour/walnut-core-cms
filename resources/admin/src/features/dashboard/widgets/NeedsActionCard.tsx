import { Link } from '@tanstack/react-router';
import { useTranslation } from 'react-i18next';
import { formatNumber } from '../../../lib/digits';
import type { NeedsActionCardData, NeedsActionItemData } from '../../../types/generated';
import type { DashboardWidgetProps } from '../registry';
import { CardEmpty, CardList, DashboardCard } from './DashboardCard';

// The counts are over every language, so the list must show every language too.
const PENDING = { 'filter.status': 'pending', 'filter.locale': 'all' };

/** Where each kind of waiting work is dealt with. Unknown kinds (a module's) are not drawn. */
function target(
    item: NeedsActionItemData,
): { to: string; params?: Record<string, string>; search?: Record<string, string> } | null {
    switch (item.kind) {
        // Entries of a module's content type (task 3.2).
        case 'pending_entries':
            return item.type === null || item.type === undefined
                ? null
                : {
                      to: '/content/$type',
                      params: { type: item.type },
                      search: PENDING,
                  };
        case 'pending_post':
            return { to: '/posts', search: PENDING };
        case 'pending_page':
            return { to: '/pages', search: PENDING };
        case 'not_found':
            return { to: '/redirects/not-found' };
        default:
            return null;
    }
}

/** "Needs your action": one line per kind of waiting work, with a link to deal with it. */
export function NeedsActionCard({ data }: DashboardWidgetProps<NeedsActionCardData>) {
    const { t, i18n } = useTranslation();
    const items = data.items.filter((item) => target(item) !== null);
    return (
        <DashboardCard title={t('dashboard.needs.title')}>
            {items.length === 0 ? (
                <CardEmpty>{t('dashboard.needs.empty')}</CardEmpty>
            ) : (
                <CardList>
                    {items.map((item) => {
                        const link = target(item);
                        return (
                            <li
                                key={`${item.kind}:${item.type ?? ''}`}
                                className="flex items-center justify-between gap-4 py-3.5"
                            >
                                <p className="flex items-center gap-2.5">
                                    <span
                                        aria-hidden="true"
                                        className="size-2 shrink-0 rounded-full bg-warning-foreground"
                                    />
                                    {t(`dashboard.needs.${item.kind}`, {
                                        shown: formatNumber(item.count, i18n.language),
                                        label: item.label ?? '',
                                    })}
                                </p>
                                {link !== null && (
                                    <Link
                                        to={link.to}
                                        params={link.params as never}
                                        search={link.search as never}
                                        className="-my-2.5 inline-flex min-h-11 min-w-11 shrink-0 items-center justify-end text-sm text-primary underline underline-offset-4"
                                    >
                                        {t(`dashboard.needs.${item.kind}_action`)}
                                    </Link>
                                )}
                            </li>
                        );
                    })}
                </CardList>
            )}
        </DashboardCard>
    );
}
