import { useQuery } from '@tanstack/react-query';
import { useMemo } from 'react';
import { useTranslation } from 'react-i18next';
import { PageHeader } from '../../components/layout/PageHeader';
import { formatNumber } from '../../lib/digits';
import { formatDate } from '../../lib/jalali';
import type { ActivityData } from '../../types/generated';
import { can, useCurrentUser } from '../auth/current-user';
import { useContentTypes } from '../content-types/api';
import { DataTable, dataColumnHelper, type FilterConfig } from '../table/DataTable';
import { useServerTable } from '../table/use-server-table';
import {
    ACTIVITY_ENDPOINT,
    ACTIVITY_KEY,
    ACTIVITY_MODULES,
    ACTIVITY_PERIODS,
    activityUsersQuery,
} from './api';
import { fieldLabel, isolate, subjectLabel, valueLabel, type ActivityWords } from './labels';

const FILTER_KEYS = ['causer_id', 'log_name', 'period'];
const CHANGES_SHOWN = 3;
const helper = dataColumnHelper<ActivityData>();

/**
 * The activity log (`/admin/activity`; task 2.6): who changed what and when, newest first.
 * Filters: user, module and period. Read-only; the values are the ones stored when the
 * change was made, with codes such as "draft" or "ar" put into words.
 */
export default function ActivityPage() {
    const { t, i18n } = useTranslation();
    const user = useCurrentUser();
    const allowed = can(user, 'activity.view');
    const canSeeUsers = can(user, 'users.view');
    const types = useContentTypes(can(user, 'content.view'));
    const words = useMemo<ActivityWords>(
        () => ({ t, lang: i18n.language, types }),
        [t, i18n.language, types],
    );

    const table = useServerTable<ActivityData>({
        queryKey: ACTIVITY_KEY,
        endpoint: ACTIVITY_ENDPOINT,
        filterKeys: FILTER_KEYS,
        enabled: allowed,
    });

    const users = useQuery({ ...activityUsersQuery, enabled: allowed && canSeeUsers });
    const userOptions = useMemo(() => users.data ?? [], [users.data]);

    const filters = useMemo<FilterConfig[]>(() => {
        const list: FilterConfig[] = [];
        if (canSeeUsers) {
            list.push({
                key: 'causer_id',
                label: t('activity.filters.user'),
                type: 'select',
                options: userOptions.map((u) => ({ value: String(u.id), label: u.name })),
            });
        }
        list.push(
            {
                key: 'log_name',
                label: t('activity.filters.module'),
                type: 'select',
                options: ACTIVITY_MODULES.map((m) => ({
                    value: m,
                    label: t(`activity.modules.${m}`),
                })),
            },
            {
                key: 'period',
                label: t('activity.filters.period'),
                type: 'select',
                options: ACTIVITY_PERIODS.map((p) => ({
                    value: p,
                    label: t(`activity.periods.${p}`),
                })),
            },
        );
        return list;
    }, [t, canSeeUsers, userOptions]);

    const columns = useMemo(
        () =>
            helper.columns([
                helper.accessor('created_at', {
                    header: t('activity.columns.time'),
                    meta: { sortKey: 'created_at', className: 'text-start' },
                    cell: ({ row }) =>
                        formatDate(row.original.created_at, i18n.language, { withTime: true }),
                }),
                helper.accessor('user_name', {
                    header: t('activity.columns.user'),
                    cell: ({ row }) => row.original.user_name ?? t('activity.noUser'),
                }),
                helper.accessor('module', {
                    header: t('activity.columns.module'),
                    cell: ({ row }) =>
                        t(`activity.modules.${row.original.module}`, {
                            defaultValue: row.original.module,
                        }),
                }),
                helper.accessor('event', {
                    header: t('activity.columns.event'),
                    cell: ({ row }) =>
                        t(`activity.events.${row.original.event}`, {
                            defaultValue: row.original.event,
                        }),
                }),
                helper.accessor('subject', {
                    header: t('activity.columns.subject'),
                    cell: ({ row }) => (
                        <span className="block max-w-xs truncate">
                            {subjectLabel(row.original, words)}
                        </span>
                    ),
                }),
                helper.accessor('changes', {
                    header: t('activity.columns.changes'),
                    cell: ({ row }) => <Changes row={row.original} words={words} />,
                }),
            ]),
        [t, i18n.language, words],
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
            <PageHeader title={t('activity.title')} description={t('activity.description')} />
            <DataTable
                table={table}
                columns={columns}
                getRowId={(row) => String(row.id)}
                caption={t('activity.title')}
                filters={filters}
                emptyMessage={t('activity.empty')}
            />
        </>
    );
}

/** The first fields that changed; the rest are counted. Values are text, so React escapes them. */
function Changes({ row, words }: { row: ActivityData; words: ActivityWords }) {
    const { t, i18n } = useTranslation();
    const { changes } = row;

    if (changes.length === 0) {
        return <span className="text-muted-foreground">{t('activity.none')}</span>;
    }

    return (
        <ul className="space-y-0.5 text-xs">
            {changes.slice(0, CHANGES_SHOWN).map((change, index) => (
                <li key={`${change.field}-${index}`}>
                    {t('activity.change', {
                        field: fieldLabel(row, change.field, words),
                        before: isolate(valueLabel(row, change.field, change.before, words)),
                        after: isolate(valueLabel(row, change.field, change.after, words)),
                    })}
                </li>
            ))}
            {changes.length > CHANGES_SHOWN ? (
                <li className="text-muted-foreground">
                    {t('activity.moreChanges', {
                        shown: formatNumber(changes.length - CHANGES_SHOWN, i18n.language),
                    })}
                </li>
            ) : null}
        </ul>
    );
}
