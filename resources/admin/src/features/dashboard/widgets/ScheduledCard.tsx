import { Link } from '@tanstack/react-router';
import { CalendarClock } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { formatDate } from '../../../lib/jalali';
import type { ScheduledCardData } from '../../../types/generated';
import type { DashboardWidgetProps } from '../registry';
import { CardEmpty, CardList, DashboardCard } from './DashboardCard';

/** "Scheduled": what goes live next, and when. */
export function ScheduledCard({ data }: DashboardWidgetProps<ScheduledCardData>) {
    const { t, i18n } = useTranslation();
    return (
        <DashboardCard title={t('dashboard.scheduled.title')}>
            {data.entries.length === 0 ? (
                <CardEmpty>{t('dashboard.scheduled.empty')}</CardEmpty>
            ) : (
                <CardList>
                    {data.entries.map((entry) => (
                        <li key={entry.id} className="flex items-start gap-3 py-3">
                            <CalendarClock
                                className="mt-0.5 size-[18px] shrink-0 text-muted-foreground"
                                aria-hidden="true"
                            />
                            <div className="min-w-0">
                                <Link
                                    to="/entries/$entryId"
                                    params={{ entryId: String(entry.id) }}
                                    className="block truncate font-medium text-primary underline-offset-4 hover:underline"
                                >
                                    {entry.title}
                                </Link>
                                {entry.at !== null && (
                                    <p className="text-xs text-muted-foreground">
                                        {formatDate(entry.at, i18n.language, { withTime: true })}
                                    </p>
                                )}
                            </div>
                        </li>
                    ))}
                </CardList>
            )}
        </DashboardCard>
    );
}
