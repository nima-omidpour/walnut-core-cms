import { useQueryClient } from '@tanstack/react-query';
import { Plus, Upload } from 'lucide-react';
import { useMemo, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { PageHeader } from '../../components/layout/PageHeader';
import { Button } from '../../components/ui/button';
import { toast } from '../../components/ui/toaster';
import { formatNumber } from '../../lib/digits';
import { formatDate } from '../../lib/jalali';
import type { RedirectData } from '../../types/generated';
import { can, useCurrentUser } from '../auth/current-user';
import { ConfirmDialog } from '../entries/ConfirmDialog';
import {
    DataTable,
    dataColumnHelper,
    type BulkAction,
    type FilterConfig,
    type StatusTabs,
} from '../table/DataTable';
import { useServerTable } from '../table/use-server-table';
import { deleteRedirects, REDIRECTS_ENDPOINT, REDIRECTS_KEY, STATUS_CODES } from './api';
import { ImportDialog } from './ImportDialog';
import { RedirectDialog } from './RedirectDialog';
import { RedirectsTabs } from './RedirectsTabs';

const FILTER_KEYS = ['search', 'status_code'];
const helper = dataColumnHelper<RedirectData>();

/**
 * Redirects (`/admin/redirects`, needs `redirects.manage`; task 1.17): the list with search,
 * a 301/302 filter, edit, delete and bulk delete; new redirects by hand or from a CSV file.
 */
export default function RedirectsPage() {
    const { t, i18n } = useTranslation();
    const user = useCurrentUser();
    const allowed = can(user, 'redirects.manage');
    const queryClient = useQueryClient();
    const table = useServerTable<RedirectData>({
        queryKey: REDIRECTS_KEY,
        endpoint: REDIRECTS_ENDPOINT,
        filterKeys: FILTER_KEYS,
        enabled: allowed,
    });

    // null: closed; 'new': creating; otherwise the redirect being edited.
    const [editing, setEditing] = useState<RedirectData | 'new' | null>(null);
    const [importing, setImporting] = useState(false);
    const [deleting, setDeleting] = useState<number[] | null>(null);
    const [busy, setBusy] = useState(false);

    async function confirmDelete() {
        if (deleting === null) {
            return;
        }
        setBusy(true);
        try {
            const count = await deleteRedirects(deleting);
            await queryClient.invalidateQueries({ queryKey: [REDIRECTS_KEY] });
            toast.success(t('redirects.deleted', { shown: formatNumber(count, i18n.language) }));
            setDeleting(null);
        } catch {
            toast.error(t('form.unexpected'));
        } finally {
            setBusy(false);
        }
    }

    const filters = useMemo<FilterConfig[]>(
        () => [{ key: 'search', label: t('redirects.search'), type: 'text' }],
        [t],
    );

    const tabs = useMemo<StatusTabs>(
        () => ({
            filterKey: 'status_code',
            label: t('redirects.status'),
            options: STATUS_CODES.map((code) => ({
                value: String(code),
                label: t(`redirects.statuses.${code}`),
            })),
        }),
        [t],
    );

    const bulkActions: BulkAction[] = [
        {
            label: t('redirects.delete'),
            variant: 'outline',
            onRun: (ids: string[]) => setDeleting(ids.map(Number)),
        },
    ];

    const columns = useMemo(
        () =>
            helper.columns([
                helper.accessor('from_path', {
                    header: t('redirects.from'),
                    meta: { sortKey: 'from_path', className: 'text-start' },
                    cell: ({ row }) => (
                        <button
                            type="button"
                            dir="ltr"
                            className="max-w-xs truncate text-start font-medium text-primary underline-offset-4 hover:underline"
                            onClick={() => setEditing(row.original)}
                        >
                            {row.original.from_path}
                        </button>
                    ),
                }),
                helper.accessor('to_path', {
                    header: t('redirects.to'),
                    meta: { className: 'text-start' },
                    cell: ({ row }) => (
                        <span dir="ltr" className="block max-w-xs truncate">
                            {row.original.to_path}
                        </span>
                    ),
                }),
                helper.accessor('status_code', {
                    header: t('redirects.status'),
                    cell: ({ row }) => (
                        <span className="rounded-full bg-muted px-2 py-0.5 text-xs">
                            {t(`redirects.statuses.${row.original.status_code}`)}
                        </span>
                    ),
                }),
                helper.accessor('hits', {
                    header: t('redirects.hits'),
                    meta: { sortKey: 'hits' },
                    cell: ({ row }) => formatNumber(row.original.hits, i18n.language),
                }),
                helper.accessor('last_hit_at', {
                    header: t('redirects.lastHit'),
                    meta: { sortKey: 'last_hit_at' },
                    cell: ({ row }) =>
                        row.original.last_hit_at
                            ? formatDate(row.original.last_hit_at, i18n.language, {
                                  withTime: true,
                              })
                            : '—',
                }),
                helper.display({
                    id: 'actions',
                    header: t('redirects.actions'),
                    cell: ({ row }) => (
                        <div className="flex justify-end gap-1">
                            <Button
                                variant="ghost"
                                size="sm"
                                onClick={() => setEditing(row.original)}
                            >
                                {t('redirects.editShort')}
                            </Button>
                            <Button
                                variant="ghost"
                                size="sm"
                                className="text-destructive hover:text-destructive"
                                onClick={() => setDeleting([row.original.id])}
                            >
                                {t('redirects.delete')}
                            </Button>
                        </div>
                    ),
                }),
            ]),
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
                description={t('redirects.description')}
                actions={
                    <div className="flex flex-wrap gap-2">
                        <Button variant="outline" onClick={() => setImporting(true)}>
                            <Upload className="size-[18px]" aria-hidden="true" />
                            {t('redirects.import.button')}
                        </Button>
                        <Button onClick={() => setEditing('new')}>
                            <Plus className="size-[18px]" aria-hidden="true" />
                            {t('redirects.create')}
                        </Button>
                    </div>
                }
            />
            <RedirectsTabs />
            <DataTable
                table={table}
                columns={columns}
                getRowId={(row) => String(row.id)}
                caption={t('redirects.title')}
                tabs={tabs}
                filters={filters}
                bulkActions={bulkActions}
                emptyMessage={t('redirects.empty')}
            />
            <RedirectDialog
                open={editing !== null}
                redirect={editing === null || editing === 'new' ? undefined : editing}
                onClose={() => setEditing(null)}
            />
            <ImportDialog open={importing} onClose={() => setImporting(false)} />
            <ConfirmDialog
                open={deleting !== null}
                onOpenChange={(open) => !open && setDeleting(null)}
                title={t('redirects.deleteTitle')}
                description={t('redirects.deleteDescription', {
                    shown: formatNumber(deleting?.length ?? 0, i18n.language),
                })}
                confirmLabel={t('redirects.delete')}
                busy={busy}
                onConfirm={() => void confirmDelete()}
            />
        </>
    );
}
