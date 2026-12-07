import { useTranslation } from 'react-i18next';
import { formatNumber } from '../../../lib/digits';
import { formatDate } from '../../../lib/jalali';
import { cn } from '../../../lib/utils';
import type { HealthCheckData } from '../../../types/generated';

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

/**
 * One check: a coloured dot (never colour alone: the line says it too), what was found, and how to
 * fix a warning. Shared by the dashboard card and the system screen.
 */
export function CheckLine({
    status,
    label,
    detail,
    hint,
}: {
    status: string;
    label: string;
    detail: string;
    hint?: string;
}) {
    return (
        <li className="flex flex-wrap items-center justify-between gap-x-3 gap-y-1 py-3 text-sm">
            <span className="flex items-center gap-2.5">
                <span
                    aria-hidden="true"
                    className={cn(
                        'size-2 shrink-0 rounded-full',
                        status === 'ok' ? 'bg-primary' : 'bg-warning-foreground',
                    )}
                />
                {label}
            </span>
            <span
                className={cn(
                    'text-xs',
                    status === 'ok' ? 'text-muted-foreground' : 'text-warning-foreground',
                )}
            >
                {detail}
            </span>
            {hint !== undefined ? (
                <p className="basis-full text-xs text-muted-foreground">{hint}</p>
            ) : null}
        </li>
    );
}

/** The service and security checks of `HealthCheckData`. */
export function HealthLines({ checks }: { checks: HealthCheckData[] }) {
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

    return checks.map((check) => (
        <CheckLine
            key={check.key}
            status={String(check.status)}
            label={t(`dashboard.health.${check.key}.${check.status}`)}
            detail={detail(check)}
            hint={
                check.status === 'warning' && WITH_HINT.has(check.key)
                    ? t(`dashboard.health.${check.key}.hint`)
                    : undefined
            }
        />
    ));
}
