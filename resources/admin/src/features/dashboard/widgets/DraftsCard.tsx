import { Link } from '@tanstack/react-router';
import { useTranslation } from 'react-i18next';
import { typeLabel } from '../../content-types/api';
import { Button } from '../../../components/ui/button';
import { formatNumber } from '../../../lib/digits';
import { formatDate } from '../../../lib/jalali';
import type { DraftsCardData } from '../../../types/generated';
import type { DashboardWidgetProps } from '../registry';
import { CardEmpty, CardList, DashboardCard } from './DashboardCard';

/** "Continue writing": the user's latest drafts, each one click from the editor. */
export function DraftsCard({ data }: DashboardWidgetProps<DraftsCardData>) {
    const { t, i18n } = useTranslation();
    return (
        <DashboardCard
            title={t('dashboard.drafts.title')}
            action={
                data.total > 0 ? (
                    <Link
                        to="/posts"
                        search={{ 'filter.status': 'draft', 'filter.locale': 'all' } as never}
                        className="-my-2.5 inline-flex min-h-11 items-center text-sm text-primary underline underline-offset-4"
                    >
                        {t('dashboard.drafts.all', {
                            shown: formatNumber(data.total, i18n.language),
                        })}
                    </Link>
                ) : undefined
            }
        >
            {data.entries.length === 0 ? (
                <CardEmpty>{t('dashboard.drafts.empty')}</CardEmpty>
            ) : (
                <CardList>
                    {data.entries.map((entry) => (
                        <li
                            key={entry.id}
                            className="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 py-3"
                        >
                            <div className="min-w-0 flex-[1_1_10rem]">
                                <p className="truncate font-medium">{entry.title}</p>
                                <p className="text-xs text-muted-foreground">
                                    {t(`dashboard.type.${entry.type}`, {
                                        defaultValue: typeLabel(entry.type),
                                    })}
                                    {entry.at !== null &&
                                        ` · ${t('dashboard.drafts.edited', {
                                            at: formatDate(entry.at, i18n.language, {
                                                withTime: true,
                                            }),
                                        })}`}
                                </p>
                            </div>
                            <Button asChild variant="outline" className="shrink-0">
                                <Link to="/entries/$entryId" params={{ entryId: String(entry.id) }}>
                                    {t('dashboard.drafts.continue')}
                                </Link>
                            </Button>
                        </li>
                    ))}
                </CardList>
            )}
        </DashboardCard>
    );
}
