import { useQuery, useQueryClient } from '@tanstack/react-query';
import { Link } from '@tanstack/react-router';
import { Download, Paperclip } from 'lucide-react';
import { useMemo, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { PageHeader } from '../../components/layout/PageHeader';
import { Button } from '../../components/ui/button';
import { toast } from '../../components/ui/toaster';
import { formatNumber } from '../../lib/digits';
import { formatDate } from '../../lib/jalali';
import { cn } from '../../lib/utils';
import type { FormSubmissionData } from '../../types/generated';
import { can, useCurrentUser } from '../auth/current-user';
import { ConfirmDialog } from '../entries/ConfirmDialog';
import {
    DataTable,
    dataColumnHelper,
    type BulkAction,
    type FilterConfig,
} from '../table/DataTable';
import { useServerTable } from '../table/use-server-table';
import { bulkSubmissions, downloadExport, formQuery, FORMS_KEY, submissionsEndpoint } from './api';
import { SubmissionDialog } from './SubmissionDialog';

const FILTER_KEYS = ['search'];
const helper = dataColumnHelper<FormSubmissionData>();

/**
 * What visitors sent to one form (`/admin/forms/{id}/messages`, needs `forms.view`): search, read,
 * export as CSV; with `forms.manage` also delete.
 */
export default function SubmissionsPage({ formId }: { formId: string }) {
    const { t, i18n } = useTranslation();
    const user = useCurrentUser();
    const allowed = can(user, 'forms.view');
    const manages = can(user, 'forms.manage');
    const queryClient = useQueryClient();
    const id = Number(formId);
    const listKey = `form-messages-${id}`;
    const form = useQuery({ ...formQuery(id), enabled: allowed });
    const table = useServerTable<FormSubmissionData>({
        queryKey: listKey,
        endpoint: submissionsEndpoint(id),
        filterKeys: FILTER_KEYS,
        enabled: allowed,
    });
    const [reading, setReading] = useState<number | null>(null);
    const [deleting, setDeleting] = useState<number[] | null>(null);
    const [busy, setBusy] = useState(false);
    const [exporting, setExporting] = useState(false);

    async function refresh() {
        await Promise.all([
            queryClient.invalidateQueries({ queryKey: [listKey] }),
            queryClient.invalidateQueries({ queryKey: FORMS_KEY }),
        ]);
    }

    async function confirmDelete() {
        if (deleting === null) {
            return;
        }
        setBusy(true);
        try {
            const count = await bulkSubmissions(id, 'delete', deleting);
            await refresh();
            toast.success(
                t('forms.messageList.deleted', { shown: formatNumber(count, i18n.language) }),
            );
            setDeleting(null);
        } catch {
            toast.error(t('form.unexpected'));
        } finally {
            setBusy(false);
        }
    }

    async function markRead(ids: number[]) {
        try {
            await bulkSubmissions(id, 'mark_read', ids);
            await refresh();
        } catch {
            toast.error(t('form.unexpected'));
        }
    }

    async function exportCsv() {
        setExporting(true);
        try {
            await downloadExport(id);
        } catch {
            toast.error(t('forms.messageList.downloadFailed'));
        } finally {
            setExporting(false);
        }
    }

    const filters = useMemo<FilterConfig[]>(
        () => [{ key: 'search', label: t('forms.messageList.search'), type: 'text' }],
        [t],
    );

    const bulkActions: BulkAction[] = [
        {
            label: t('forms.messageList.markRead'),
            variant: 'outline',
            onRun: (ids: string[]) => markRead(ids.map(Number)),
        },
        ...(manages
            ? [
                  {
                      label: t('forms.delete'),
                      variant: 'outline' as const,
                      onRun: (ids: string[]) => setDeleting(ids.map(Number)),
                  },
              ]
            : []),
    ];

    const columns = useMemo(
        () =>
            helper.columns([
                helper.display({
                    id: 'summary',
                    header: t('forms.messageList.message'),
                    meta: { className: 'text-start' },
                    cell: ({ row }) => (
                        <button
                            type="button"
                            className={cn(
                                'block max-w-md truncate text-start underline-offset-4 hover:underline',
                                row.original.read ? '' : 'font-bold text-primary',
                            )}
                            onClick={() => setReading(row.original.id)}
                        >
                            {!row.original.read && (
                                <span className="sr-only">{t('forms.messageList.new')}: </span>
                            )}
                            {row.original.values
                                .slice(0, 3)
                                .map((value) => value.value)
                                .join(' · ') || t('forms.messageList.fileOnly')}
                        </button>
                    ),
                }),
                helper.display({
                    id: 'files',
                    header: t('forms.messageList.files'),
                    cell: ({ row }) =>
                        row.original.files.length > 0 ? (
                            <span className="inline-flex items-center gap-1">
                                <Paperclip className="size-4" aria-hidden="true" />
                                {formatNumber(row.original.files.length, i18n.language)}
                            </span>
                        ) : (
                            '—'
                        ),
                }),
                helper.accessor('created_at', {
                    header: t('forms.messageList.date'),
                    meta: { sortKey: 'created_at' },
                    cell: ({ row }) =>
                        row.original.created_at
                            ? formatDate(row.original.created_at, i18n.language, {
                                  withTime: true,
                              })
                            : '—',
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
                title={form.data?.name ?? t('forms.messages')}
                description={t('forms.messageList.description')}
                actions={
                    <div className="flex flex-wrap gap-2">
                        <Button variant="outline" asChild>
                            <Link to="/forms">{t('forms.back')}</Link>
                        </Button>
                        <Button disabled={exporting} onClick={() => void exportCsv()}>
                            <Download className="size-[18px]" aria-hidden="true" />
                            {t('forms.messageList.export')}
                        </Button>
                    </div>
                }
            />
            <DataTable
                table={table}
                columns={columns}
                getRowId={(row) => String(row.id)}
                caption={t('forms.messages')}
                filters={filters}
                bulkActions={bulkActions}
                emptyMessage={t('forms.messageList.empty')}
            />
            <SubmissionDialog
                formId={id}
                submissionId={reading}
                listKey={listKey}
                onClose={() => setReading(null)}
            />
            <ConfirmDialog
                open={deleting !== null}
                onOpenChange={(open) => !open && setDeleting(null)}
                title={t('forms.messageList.deleteTitle')}
                description={t('forms.messageList.deleteDescription', {
                    shown: formatNumber(deleting?.length ?? 0, i18n.language),
                })}
                confirmLabel={t('forms.delete')}
                busy={busy}
                onConfirm={() => void confirmDelete()}
            />
        </>
    );
}
