import { useQuery, useQueryClient } from '@tanstack/react-query';
import { Link } from '@tanstack/react-router';
import { Plus } from 'lucide-react';
import { useMemo, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { PageHeader } from '../../components/layout/PageHeader';
import { Button } from '../../components/ui/button';
import { toast } from '../../components/ui/toaster';
import { API_BASE } from '../../lib/http';
import { formatDate } from '../../lib/jalali';
import { can, useCurrentUser } from '../auth/current-user';
import {
    DataTable,
    dataColumnHelper,
    type BulkAction,
    type FilterConfig,
    type StatusTabs,
} from '../table/DataTable';
import { useServerTable } from '../table/use-server-table';
import type { EntrySummaryData } from '../../types/generated';
import { useContentType, type EntryType } from '../content-types/api';
import { languagesQuery, useSiteLanguages } from '../languages/api';
import { bulkEntries, type BulkEntryAction } from './api';
import { ConfirmDialog } from './ConfirmDialog';
import { EntryStatusBadge } from './EntryStatusBadge';
import { OutdatedBadge } from './TranslationStatus';

const FILTER_KEYS = ['search', 'status', 'locale'];
const STATUSES = ['draft', 'pending', 'scheduled', 'published'] as const;
const helper = dataColumnHelper<EntrySummaryData>();

/**
 * The list of pages, posts or the entries of a module's content type (docs/05, the shared list
 * layout; task 3.2): status tabs, a search box, a
 * table with bulk publish and trash, and quick actions per row. What a user may do follows
 * the entry's `abilities`; the server still checks every change. On a site with several languages
 * the list starts with the main one, so an entry is not repeated once per translation; the
 * language filter shows another language or all of them.
 */
export function EntryListPage({ type }: { type: EntryType }) {
    const { t, i18n } = useTranslation();
    const user = useCurrentUser();
    const queryClient = useQueryClient();
    const canView = can(user, 'content.view');
    const canCreate = can(user, 'content.create');
    const canPublish = can(user, 'content.publish');
    const canDelete = can(user, 'content.delete');

    const contentType = useContentType(type);
    const languages = useSiteLanguages();
    // The list waits for the languages: its first request already needs the main one.
    const { isPending: languagesPending } = useQuery(languagesQuery);
    const mainLanguage = languages.find((language) => language.main)?.code ?? '';
    const defaultFilters = useMemo(() => ({ locale: mainLanguage }), [mainLanguage]);
    const builtIn = type === 'post' || type === 'page';
    const listKey = type === 'post' ? 'posts' : type === 'page' ? 'pages' : `entries:${type}`;
    const fixedParams = useMemo(() => ({ 'filter[type]': type }), [type]);
    const table = useServerTable<EntrySummaryData>({
        queryKey: listKey,
        endpoint: `${API_BASE}/entries`,
        filterKeys: FILTER_KEYS,
        enabled: canView && !languagesPending,
        fixedParams,
        defaultFilters,
    });
    // One language at a time needs no column that says the same in every row.
    const showLanguage = languages.length > 0 && table.state.filters.locale === undefined;

    const [busy, setBusy] = useState(false);
    // The ids waiting for confirmation before they go to the trash.
    const [trashing, setTrashing] = useState<number[] | null>(null);

    const tabs = useMemo<StatusTabs>(
        () => ({
            filterKey: 'status',
            label: t('entries.list.statusLabel'),
            options: STATUSES.map((status) => ({
                value: status,
                label: t(`entries.status.${status}`),
            })),
        }),
        [t],
    );

    const filters = useMemo<FilterConfig[]>(
        () => [
            { key: 'search', label: t('entries.list.search'), type: 'text' },
            ...(languages.length > 0
                ? [
                      {
                          key: 'locale',
                          label: t('entries.list.language'),
                          type: 'select' as const,
                          options: languages.map((language) => ({
                              value: language.code,
                              label: language.label,
                          })),
                      },
                  ]
                : []),
        ],
        [t, languages],
    );

    /** Runs a bulk change, then refreshes every list and any open entry. */
    async function run(action: BulkEntryAction, ids: number[]) {
        setBusy(true);
        try {
            const result = await bulkEntries(action, ids);
            await Promise.all([
                queryClient.invalidateQueries({ queryKey: [listKey] }),
                queryClient.invalidateQueries({ queryKey: ['entries'] }),
            ]);
            if (result.failed.length > 0) {
                // The server says why each one failed; show that instead of a vague guess.
                const reasons = [
                    ...new Set(result.failed.map((item) => item.message).filter((m) => m !== '')),
                ];
                if (reasons.length === 0) {
                    toast.error(
                        t('entries.list.partial', {
                            done: result.succeeded.length,
                            failed: result.failed.length,
                        }),
                    );
                } else if (result.succeeded.length === 0) {
                    toast.error(reasons.join(' '));
                } else {
                    toast.error(
                        t('entries.list.partialReasons', {
                            done: result.succeeded.length,
                            failed: result.failed.length,
                            reasons: reasons.join(' '),
                        }),
                    );
                }
            } else {
                toast.success(t(`entries.list.done.${action}`, { count: result.succeeded.length }));
            }
        } catch {
            toast.error(t('form.unexpected'));
        } finally {
            setBusy(false);
        }
    }

    async function confirmTrash() {
        if (trashing === null) {
            return;
        }
        const ids = trashing;
        setTrashing(null);
        await run('trash', ids);
    }

    const bulkActions: BulkAction[] = [
        ...(canPublish
            ? [
                  {
                      label: t('entries.list.bulk.publish'),
                      onRun: (ids: string[]) => run('publish', ids.map(Number)),
                  },
              ]
            : []),
        ...(canDelete
            ? [
                  {
                      label: t('entries.list.bulk.trash'),
                      variant: 'outline' as const,
                      onRun: (ids: string[]) => setTrashing(ids.map(Number)),
                  },
              ]
            : []),
    ];

    const columns = useMemo(
        () =>
            helper.columns([
                helper.accessor('title', {
                    header: t('entries.list.title'),
                    meta: { sortKey: 'title' },
                    cell: ({ row }) => (
                        <div className="min-w-0">
                            <Link
                                to="/entries/$entryId"
                                params={{ entryId: String(row.original.id) }}
                                className="font-medium text-primary underline-offset-4 hover:underline"
                            >
                                {row.original.title}
                            </Link>
                            <p className="truncate text-xs text-muted-foreground" dir="ltr">
                                {row.original.slug}
                            </p>
                        </div>
                    ),
                }),
                ...(showLanguage
                    ? [
                          helper.accessor('locale', {
                              header: t('entries.list.language'),
                              cell: ({ row }) =>
                                  languages.find((item) => item.code === row.original.locale)
                                      ?.label ?? row.original.locale,
                          }),
                      ]
                    : []),
                helper.accessor('status', {
                    header: t('entries.list.status'),
                    cell: ({ row }) => {
                        // Only the languages that are switched on; the others are not on the site.
                        const outdated = languages
                            .filter((item) =>
                                row.original.outdated_translations.includes(item.code),
                            )
                            .map((item) => item.label);
                        return (
                            <span className="flex flex-wrap items-center gap-1">
                                <EntryStatusBadge status={row.original.status} />
                                {row.original.translation_outdated && <OutdatedBadge />}
                                {outdated.length > 0 && <OutdatedBadge languages={outdated} />}
                            </span>
                        );
                    },
                }),
                helper.accessor((row) => row.author?.name ?? '', {
                    id: 'author',
                    header: t('entries.list.author'),
                    cell: (info) => info.getValue() || '—',
                }),
                helper.accessor('published_at', {
                    header: t('entries.list.publishedAt'),
                    meta: { sortKey: 'published_at' },
                    cell: ({ row }) =>
                        row.original.published_at
                            ? formatDate(row.original.published_at, i18n.language, {
                                  withTime: true,
                              })
                            : '—',
                }),
                helper.accessor('updated_at', {
                    header: t('entries.list.updatedAt'),
                    meta: { sortKey: 'updated_at' },
                    cell: ({ row }) =>
                        row.original.updated_at
                            ? formatDate(row.original.updated_at, i18n.language, {
                                  withTime: true,
                              })
                            : '—',
                }),
                helper.display({
                    id: 'actions',
                    header: t('entries.list.actions'),
                    cell: ({ row }) => {
                        const entry = row.original;
                        return (
                            <div className="flex flex-wrap justify-end gap-1">
                                {entry.abilities.publish && entry.status !== 'published' && (
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        disabled={busy}
                                        onClick={() => void run('publish', [entry.id])}
                                    >
                                        {t('entries.list.publish')}
                                    </Button>
                                )}
                                {entry.abilities.delete && (
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        className="text-destructive hover:text-destructive"
                                        disabled={busy}
                                        onClick={() => setTrashing([entry.id])}
                                    >
                                        {t('entries.list.trash')}
                                    </Button>
                                )}
                            </div>
                        );
                    },
                }),
            ]),
        // `run` only uses stable values from the query client and translations.
        // eslint-disable-next-line react-hooks/exhaustive-deps
        [t, i18n.language, busy, listKey, languages, showLanguage],
    );

    if (!canView || contentType === undefined) {
        return (
            <p role="alert" className="text-sm text-destructive">
                {canView ? t('entries.list.unknownType') : t('common.forbidden')}
            </p>
        );
    }

    // Built-in types have their own wording; a module's type is named by its own labels.
    const title = builtIn ? t(`entries.list.${type}Title`) : contentType.label;
    return (
        <>
            <PageHeader
                title={title}
                description={
                    builtIn
                        ? t(`entries.list.${type}Description`)
                        : t('entries.list.typeDescription', { label: contentType.label })
                }
                actions={
                    canCreate ? (
                        <Button asChild>
                            <Link
                                to="/entries/$entryId"
                                params={{ entryId: 'new' }}
                                search={{ type }}
                            >
                                <Plus className="size-[18px]" aria-hidden="true" />
                                {builtIn
                                    ? t(`entries.new.${type}`)
                                    : t('entries.new.typed', { label: contentType.singular_label })}
                            </Link>
                        </Button>
                    ) : undefined
                }
            />
            <DataTable
                table={table}
                columns={columns}
                getRowId={(row) => String(row.id)}
                caption={title}
                tabs={tabs}
                filters={filters}
                bulkActions={bulkActions}
                emptyMessage={t('entries.list.empty')}
            />
            <ConfirmDialog
                open={trashing !== null}
                onOpenChange={(open) => !open && setTrashing(null)}
                title={t('entries.list.trashTitle', { count: trashing?.length ?? 0 })}
                description={t('entries.list.trashDescription')}
                confirmLabel={t('entries.list.trashConfirm')}
                busy={busy}
                onConfirm={() => void confirmTrash()}
            />
        </>
    );
}
