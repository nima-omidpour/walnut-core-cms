import { useMutation, useQuery } from '@tanstack/react-query';
import { Eraser } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { serverMessage } from '../../components/form/server-errors';
import { PageHeader } from '../../components/layout/PageHeader';
import { Button } from '../../components/ui/button';
import { toast } from '../../components/ui/toaster';
import { formatBytes } from '../../lib/bytes';
import { displayDigits } from '../../lib/digits';
import type { SystemCheckData } from '../../types/generated';
import { can, useCurrentUser } from '../auth/current-user';
import { CheckLine, HealthLines } from '../dashboard/widgets/HealthList';
import { clearCache, systemQuery } from './api';
import { LogViewer } from './LogViewer';

/**
 * System tools (`/admin/system`; task 3.10): whether the server can run the CMS, the scheduler,
 * queue, backup and security checks, "Clear cache", and the logs for those with `system.logs`.
 */
export default function SystemPage() {
    const { t, i18n } = useTranslation();
    const user = useCurrentUser();
    const canView = can(user, 'system.view');
    const query = useQuery({ ...systemQuery, enabled: canView });
    const clear = useMutation({
        mutationFn: clearCache,
        onSuccess: () => toast.success(t('system.cleared')),
        onError: (error) => toast.error(serverMessage(error) ?? t('form.unexpected')),
    });

    if (!canView) {
        return (
            <p role="alert" className="text-sm text-destructive">
                {t('common.forbidden')}
            </p>
        );
    }

    function detail(check: SystemCheckData): string {
        if (check.value === null) {
            return t(`dashboard.health.${check.status}`);
        }
        if (check.key === 'disk') {
            return formatBytes(Number(check.value), i18n.language);
        }
        return check.key === 'php' ? displayDigits(check.value, i18n.language) : check.value;
    }

    const data = query.data;

    return (
        <>
            <PageHeader
                title={t('system.title')}
                description={t('system.description')}
                actions={
                    can(user, 'system.cache') ? (
                        <Button onClick={() => clear.mutate()} disabled={clear.isPending}>
                            <Eraser className="size-[18px]" aria-hidden="true" />
                            {t('system.clearCache')}
                        </Button>
                    ) : undefined
                }
            />

            {query.isError ? (
                <p role="alert" className="text-sm text-destructive">
                    {t('table.error')}
                </p>
            ) : null}

            <div className="space-y-6">
                {data !== undefined ? (
                    <div className="grid items-start gap-6 lg:grid-cols-2">
                        <section
                            aria-labelledby="system-server"
                            className="rounded-xl border bg-card p-6"
                        >
                            <h2 id="system-server" className="font-semibold">
                                {t('system.server')}
                            </h2>
                            <ul className="divide-y">
                                {data.server.map((check) => (
                                    <CheckLine
                                        key={check.key}
                                        status={check.status}
                                        label={t(`system.checks.${check.key}.${check.status}`)}
                                        detail={detail(check)}
                                        hint={
                                            check.status === 'warning'
                                                ? t(`system.checks.${check.key}.hint`)
                                                : undefined
                                        }
                                    />
                                ))}
                            </ul>
                            <p className="mt-3 text-xs text-muted-foreground">
                                {t('system.version', {
                                    version: displayDigits(data.cms_version, i18n.language),
                                })}
                            </p>
                        </section>
                        <section
                            aria-labelledby="system-site"
                            className="rounded-xl border bg-card p-6"
                        >
                            <h2 id="system-site" className="font-semibold">
                                {t('system.site')}
                            </h2>
                            <ul className="divide-y">
                                <HealthLines checks={data.site} />
                            </ul>
                        </section>
                    </div>
                ) : null}

                {can(user, 'system.logs') ? <LogViewer /> : null}
            </div>
        </>
    );
}
