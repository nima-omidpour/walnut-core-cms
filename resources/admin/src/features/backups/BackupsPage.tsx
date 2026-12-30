import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Download, DatabaseBackup } from 'lucide-react';
import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { PageHeader } from '../../components/layout/PageHeader';
import { Button } from '../../components/ui/button';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '../../components/ui/table';
import { toast } from '../../components/ui/toaster';
import { serverMessage } from '../../components/form/server-errors';
import { formatNumber } from '../../lib/digits';
import { formatDate } from '../../lib/jalali';
import { can, useCurrentUser } from '../auth/current-user';
import { useConfirmedRun } from '../auth/password-confirmation';
import { BACKUPS_KEY, backupsQuery, createDownloadLink, startBackup } from './api';

/** After "Back up now", the list refreshes every few seconds for this long. */
const WATCH_MS = 120_000;
const WATCH_INTERVAL_MS = 5_000;

function formatSize(bytes: number, lang: string): string {
    const units = ['B', 'KB', 'MB', 'GB'] as const;
    let value = bytes;
    let unit = 0;
    while (value >= 1024 && unit < units.length - 1) {
        value /= 1024;
        unit += 1;
    }
    return `${formatNumber(Math.round(value * 10) / 10, lang)} ${units[unit]}`;
}

/**
 * Backups (`/admin/backups`; task 2.7, docs/07): the encrypted backups on this server, the result
 * of the last run, "Back up now" and password-confirmed downloads. The archive password and the
 * APP_KEY live in `.env` and are not part of any backup, which the screen says plainly.
 */
export default function BackupsPage() {
    const { t, i18n } = useTranslation();
    const user = useCurrentUser();
    const queryClient = useQueryClient();
    const confirmed = useConfirmedRun();
    const canView = can(user, 'backups.view');
    const canCreate = can(user, 'backups.create');
    const canDownload = can(user, 'backups.download');

    // Poll for a short while after a backup was queued.
    const [watching, setWatching] = useState(false);
    const query = useQuery({
        ...backupsQuery,
        enabled: canView,
        refetchInterval: watching ? WATCH_INTERVAL_MS : false,
    });

    useEffect(() => {
        if (!watching) {
            return undefined;
        }
        const timer = window.setTimeout(() => setWatching(false), WATCH_MS);
        return () => window.clearTimeout(timer);
    }, [watching]);

    const start = useMutation({
        mutationFn: () => confirmed(startBackup),
        onSuccess: () => {
            toast.success(t('backups.queued'));
            setWatching(true);
            void queryClient.invalidateQueries({ queryKey: BACKUPS_KEY });
        },
        onError: (error) => toast.error(serverMessage(error) ?? t('form.unexpected')),
    });

    const download = useMutation({
        mutationFn: (name: string) => confirmed(() => createDownloadLink(name)),
        // The link is signed and short-lived; the browser downloads it as a normal file.
        onSuccess: (url) => window.location.assign(url),
        onError: (error) => toast.error(serverMessage(error) ?? t('form.unexpected')),
    });

    if (!canView) {
        return (
            <p role="alert" className="text-sm text-destructive">
                {t('common.forbidden')}
            </p>
        );
    }

    const data = query.data;

    return (
        <>
            <PageHeader
                title={t('backups.title')}
                description={t('backups.description')}
                actions={
                    canCreate ? (
                        <Button
                            onClick={() => start.mutate()}
                            disabled={start.isPending || data?.configured === false}
                        >
                            <DatabaseBackup className="size-[18px]" aria-hidden="true" />
                            {t('backups.runNow')}
                        </Button>
                    ) : undefined
                }
            />

            {data?.configured === false ? (
                <p
                    role="alert"
                    className="mb-4 rounded-xl border border-warning-foreground/40 bg-card p-4 text-sm"
                >
                    {t('backups.notConfigured')}
                </p>
            ) : null}

            {data !== undefined ? (
                <section
                    aria-labelledby="backups-status"
                    className="mb-6 rounded-xl border bg-card p-6 text-sm"
                >
                    <h2 id="backups-status" className="mb-3 font-semibold">
                        {t('backups.statusTitle')}
                    </h2>
                    <dl className="grid gap-x-6 gap-y-2 sm:grid-cols-[auto_1fr]">
                        <dt className="text-muted-foreground">{t('backups.lastRun')}</dt>
                        <dd>
                            {data.last_at === null
                                ? t('backups.never')
                                : `${t(`backups.status.${data.last_status ?? 'failed'}`)} · ${formatDate(data.last_at, i18n.language, { withTime: true })}`}
                            {data.last_status === 'failed' && data.last_error !== null ? (
                                <span className="mt-1 block text-destructive">
                                    {data.last_error}
                                </span>
                            ) : null}
                        </dd>
                        <dt className="text-muted-foreground">{t('backups.offsite')}</dt>
                        <dd>
                            {data.offsite_disk === null
                                ? t('backups.offsiteNone')
                                : t(`backups.offsiteState.${data.last_offsite ?? 'none'}`, {
                                      disk: data.offsite_disk,
                                  })}
                        </dd>
                        <dt className="text-muted-foreground">{t('backups.kept')}</dt>
                        <dd>
                            {t('backups.keptValue', {
                                shown: formatNumber(data.keep, i18n.language),
                            })}
                        </dd>
                    </dl>
                    <p className="mt-4 text-muted-foreground">{t('backups.appKeyNote')}</p>
                </section>
            ) : null}

            {data !== undefined && data.backups.length === 0 ? (
                <p className="text-sm text-muted-foreground">{t('backups.empty')}</p>
            ) : null}

            {data !== undefined && data.backups.length > 0 ? (
                <Table>
                    <caption className="sr-only">{t('backups.title')}</caption>
                    <TableHeader>
                        <TableRow>
                            <TableHead className="text-start">
                                {t('backups.columns.name')}
                            </TableHead>
                            <TableHead className="text-start">
                                {t('backups.columns.time')}
                            </TableHead>
                            <TableHead className="text-start">
                                {t('backups.columns.size')}
                            </TableHead>
                            {canDownload ? (
                                <TableHead className="text-end">
                                    {t('backups.columns.actions')}
                                </TableHead>
                            ) : null}
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {data.backups.map((backup) => (
                            <TableRow key={backup.name}>
                                <TableCell className="text-start">
                                    <span dir="ltr" className="block truncate font-medium">
                                        {backup.name}
                                    </span>
                                </TableCell>
                                <TableCell>
                                    {formatDate(backup.created_at, i18n.language, {
                                        withTime: true,
                                    })}
                                </TableCell>
                                <TableCell>{formatSize(backup.size, i18n.language)}</TableCell>
                                {canDownload ? (
                                    <TableCell className="text-end">
                                        <Button
                                            variant="ghost"
                                            size="sm"
                                            disabled={download.isPending}
                                            onClick={() => download.mutate(backup.name)}
                                        >
                                            <Download className="size-4" aria-hidden="true" />
                                            {t('backups.download')}
                                        </Button>
                                    </TableCell>
                                ) : null}
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            ) : null}
        </>
    );
}
