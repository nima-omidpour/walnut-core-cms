import { useTranslation } from 'react-i18next';
import { formatNumber } from '../../../lib/digits';
import { formatDate } from '../../../lib/jalali';
import { cn } from '../../../lib/utils';
import type { HealthCardData, HealthCheckData } from '../../../types/generated';
import type { DashboardWidgetProps } from '../registry';
import { CardList, DashboardCard } from './DashboardCard';

/** Checks whose warning comes with a line on how to fix it (`dashboard.health.<key>.hint`). */
const WITH_HINT = new Set([
    'scheduler',
    'backup',
    'debug',
    'environment',
    'installer',
    'https',
    'media_probe',
]);

/** "Site health": a line per check, with a coloured dot (never colour alone: the line says it too). */
export function HealthCard({ data }: DashboardWidgetProps<HealthCardData>) {
    const { t, i18n } = useTranslation();

    function detail(check: HealthCheckData): string {
        if (check.at !== null) {
            return formatDate(check.at, i18n.language, { withTime: true });
        }
        if (check.count !== null) {
            return formatNumber(check.count, i18n.language);
        }
        return t(`dashboard.health.${check.status}`);
    }

    return (
        <DashboardCard title={t('dashboard.health.title')}>
            <CardList>
                {data.checks.map((check) => (
                    <li
                        key={check.key}
                        className="flex flex-wrap items-center justify-between gap-x-3 gap-y-1 py-3 text-sm"
                    >
                        <span className="flex items-center gap-2.5">
                            <span
                                aria-hidden="true"
                                className={cn(
                                    'size-2 shrink-0 rounded-full',
                                    check.status === 'ok' ? 'bg-primary' : 'bg-warning-foreground',
                                )}
                            />
                            {t(`dashboard.health.${check.key}.${check.status}`)}
                        </span>
                        <span
                            className={cn(
                                'text-xs',
                                check.status === 'ok'
                                    ? 'text-muted-foreground'
                                    : 'text-warning-foreground',
                            )}
                        >
                            {detail(check)}
                        </span>
                        {check.status === 'warning' && WITH_HINT.has(check.key) ? (
                            <p className="basis-full text-xs text-muted-foreground">
                                {t(`dashboard.health.${check.key}.hint`)}
                            </p>
                        ) : null}
                    </li>
                ))}
            </CardList>
        </DashboardCard>
    );
}
