import { useQueryClient } from '@tanstack/react-query';
import { Trash2 } from 'lucide-react';
import { useMemo, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { PageHeader } from '../../components/layout/PageHeader';
import { Button } from '../../components/ui/button';
import { toast } from '../../components/ui/toaster';
import { formatNumber } from '../../lib/digits';
import { formatDate } from '../../lib/jalali';
import type { NotFoundLogData } from '../../types/generated';
import { can, useCurrentUser } from '../auth/current-user';
import { ConfirmDialog } from '../entries/ConfirmDialog';
import { DataTable, dataColumnHelper, type FilterConfig } from '../table/DataTable';
import { useServerTable } from '../table/use-server-table';
import { clearNotFound, NOT_FOUND_ENDPOINT, NOT_FOUND_KEY, removeNotFound } from './api';
import { RedirectDialog } from './RedirectDialog';
import { RedirectsTabs } from './RedirectsTabs';

const FILTER_KEYS = ['search'];
const helper = dataColumnHelper<NotFoundLogData>();

/**
 * The 404 log (`/admin/redirects/not-found`; task 1.17): public addresses that showed "page not
 * found", most asked-for first. "Create redirect" opens the redirect dialog with the address
 * filled in; saving it takes the address off the log.
 */
export default function NotFoundLogPage() {
    const { t, i18n } = useTranslation();
    const user = useCurrentUser();
    const allowed = can(user, 'redirects.manage');
    const queryClient = useQueryClient();
    const table = useServerTable<NotFoundLogData>({
        queryKey: NOT_FOUND_KEY,
        endpoint: NOT_FOUND_ENDPOINT,
        filterKeys: FILTER_KEYS,
        enabled: allowed,
    });

    const [redirecting, setRedirecting] = useState<string | null>(null);
    const [clearing, setClearing] = useState(false);
    const [busy, setBusy] = useState(false);

    async function refresh() {
        await queryClient.invalidateQueries({ queryKey: [NOT_FOUND_KEY] });
    }

    async function remove(id: number) {
        try {
            await removeNotFound(id);
            await refresh();
        } catch {
            toast.error(t('form.unexpected'));
        }
    }

    async function confirmClear() {
        setBusy(true);
        try {
            await clearNotFound();
            await refresh();
            setClearing(false);
        } catch {
            toast.error(t('form.unexpected'));
        } finally {
            setBusy(false);
        }
    }

    const filters = useMemo<FilterConfig[]>(
        () => [{ key: 'search', label: t('redirects.notFound.search'), type: 'text' }],
        [t],
    );

    const columns = useMemo(
        () =>
            helper.columns([
                helper.accessor('path', {
                    header: t('redirects.notFound.path'),
                    meta: { sortKey: 'path', className: 'text-start' },
                    cell: ({ row }) => (
                        <span dir="ltr" className="block max-w-md truncate font-medium">
                            {row.original.path}
                        </span>
                    ),
                }),
                helper.accessor('hits', {
                    header: t('redirects.notFound.hits'),
                    meta: { sortKey: 'hits' },
                    cell: ({ row }) => formatNumber(row.original.hits, i18n.language),
                }),
                helper.accessor('last_seen_at', {
                    header: t('redirects.notFound.lastSeen'),
                    meta: { sortKey: 'last_seen_at' },
                    cell: ({ row }) =>
                        formatDate(row.original.last_seen_at, i18n.language, { withTime: true }),
                }),
                helper.display({
                    id: 'actions',
                    header: t('redirects.actions'),
                    cell: ({ row }) => (
                        <div className="flex justify-end gap-1">
                            <Button
                                variant="ghost"
                                size="sm"
                                onClick={() => setRedirecting(row.original.path)}
                            >
                                {t('redirects.notFound.createRedirect')}
                            </Button>
                            <Button
                                variant="ghost"
                                size="sm"
                                className="text-destructive hover:text-destructive"
                                onClick={() => void remove(row.original.id)}
                            >
                                {t('redirects.notFound.remove')}
                            </Button>
                        </div>
                    ),
                }),
            ]),
        // `remove` only uses stable values from the query client and translations.
        // eslint-disable-next-line react-hooks/exhaustive-deps
        [t, i18n.language],
    );

    if (!allowed) {
        return (
            <p role="alert" className="text-sm text-destructive">
                {t('common.forbidden')}
            </p>
        );
    }

    return (
        <>
            <PageHeader
                title={t('redirects.title')}
                description={t('redirects.notFound.description')}
                actions={
                    <Button variant="outline" onClick={() => setClearing(true)}>
                        <Trash2 className="size-[18px]" aria-hidden="true" />
                        {t('redirects.notFound.clear')}
                    </Button>
                }
            />
            <RedirectsTabs />
            <DataTable
                table={table}
                columns={columns}
                getRowId={(row) => String(row.id)}
                caption={t('redirects.tabs.notFound')}
                filters={filters}
                emptyMessage={t('redirects.notFound.empty')}
            />
            <RedirectDialog
                open={redirecting !== null}
                initialFrom={redirecting ?? undefined}
                onClose={() => setRedirecting(null)}
            />
            <ConfirmDialog
                open={clearing}
                onOpenChange={setClearing}
                title={t('redirects.notFound.clearTitle')}
                description={t('redirects.notFound.clearDescription')}
                confirmLabel={t('redirects.notFound.clear')}
                busy={busy}
                onConfirm={() => void confirmClear()}
            />
        </>
    );
}
