import { useQuery } from '@tanstack/react-query';
import { Plus } from 'lucide-react';
import { useMemo, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { PageHeader } from '../../components/layout/PageHeader';
import { Button } from '../../components/ui/button';
import { displayDigits } from '../../lib/digits';
import { API_BASE } from '../../lib/http';
import { formatDate } from '../../lib/jalali';
import { cn } from '../../lib/utils';
import {
    DataTable,
    dataColumnHelper,
    type FilterConfig,
    type StatusTabs,
} from '../table/DataTable';
import { roleLabel } from '../roles/labels';
import { useServerTable } from '../table/use-server-table';
import type { UserData } from '../../types/generated';
import { can, useCurrentUser } from '../auth/current-user';
import { roleOptionsQuery } from './api';
import { UserFormDialog } from './UserForm';

const USER_FILTER_KEYS = ['search', 'role', 'is_active'];
const helper = dataColumnHelper<UserData>();

export default function UsersPage() {
    const { t, i18n } = useTranslation();
    const user = useCurrentUser();
    const canView = can(user, 'users.view');
    const canCreate = can(user, 'users.create');
    const canUpdate = can(user, 'users.update');

    const roles = useQuery({ ...roleOptionsQuery, enabled: can(user, 'roles.view') });
    const table = useServerTable<UserData>({
        queryKey: 'users',
        endpoint: `${API_BASE}/users`,
        filterKeys: USER_FILTER_KEYS,
        enabled: canView,
    });

    // null: closed; 'new': creating; otherwise the user being edited.
    const [editing, setEditing] = useState<UserData | 'new' | null>(null);
    const roleOptions = useMemo(() => roles.data ?? [], [roles.data]);

    const filters = useMemo<FilterConfig[]>(
        () => [
            { key: 'search', label: t('users.search'), type: 'text' },
            {
                key: 'role',
                label: t('users.role'),
                type: 'select',
                options: roleOptions.map((role) => ({
                    value: String(role.id),
                    label: roleLabel(role.name, t),
                })),
            },
        ],
        [t, roleOptions],
    );

    const tabs = useMemo<StatusTabs>(
        () => ({
            filterKey: 'is_active',
            label: t('users.status'),
            options: [
                { value: 'true', label: t('users.active') },
                { value: 'false', label: t('users.inactive') },
            ],
        }),
        [t],
    );

    const columns = useMemo(
        () =>
            helper.columns([
                helper.accessor('name', {
                    header: t('users.name'),
                    meta: { sortKey: 'name' },
                    cell: ({ row }) =>
                        canUpdate ? (
                            <button
                                type="button"
                                className="font-medium text-primary underline-offset-4 hover:underline"
                                onClick={() => setEditing(row.original)}
                            >
                                {row.original.name}
                            </button>
                        ) : (
                            row.original.name
                        ),
                }),
                helper.accessor('email', {
                    header: t('users.email'),
                    meta: { sortKey: 'email', className: 'text-start' },
                    cell: ({ row }) => <span dir="ltr">{row.original.email}</span>,
                }),
                helper.accessor('mobile', {
                    header: t('users.mobile'),
                    cell: ({ row }) => (
                        <span dir="ltr">
                            {row.original.mobile
                                ? displayDigits(row.original.mobile, i18n.language)
                                : '—'}
                        </span>
                    ),
                }),
                helper.accessor(
                    (row) => row.roles.map((role) => roleLabel(role.name, t)).join('، '),
                    {
                        id: 'roles',
                        header: t('users.roles'),
                        cell: (info) => info.getValue(),
                    },
                ),
                helper.accessor('is_active', {
                    header: t('users.status'),
                    cell: ({ row }) => (
                        <span
                            className={cn(
                                'rounded-full px-2 py-0.5 text-xs',
                                row.original.is_active
                                    ? 'bg-muted'
                                    : 'bg-destructive/10 text-destructive',
                            )}
                        >
                            {row.original.is_active ? t('users.active') : t('users.inactive')}
                        </span>
                    ),
                }),
                helper.accessor('two_factor_enabled', {
                    header: t('twoFactor.column'),
                    cell: ({ row }) =>
                        row.original.two_factor_enabled ? t('twoFactor.on') : t('twoFactor.off'),
                }),
                helper.accessor('last_login_at', {
                    header: t('users.lastLogin'),
                    meta: { sortKey: 'last_login_at' },
                    cell: ({ row }) =>
                        row.original.last_login_at
                            ? formatDate(row.original.last_login_at, i18n.language, {
                                  withTime: true,
                              })
                            : '—',
                }),
            ]),
        [t, i18n.language, canUpdate],
    );

    if (!canView) {
        return (
            <p role="alert" className="text-sm text-destructive">
                {t('common.forbidden')}
            </p>
        );
    }

    return (
        <>
            <PageHeader
                title={t('users.title')}
                description={t('users.description')}
                actions={
                    canCreate ? (
                        <Button onClick={() => setEditing('new')}>
                            <Plus className="size-[18px]" aria-hidden="true" />
                            {t('users.create')}
                        </Button>
                    ) : undefined
                }
            />
            <DataTable
                table={table}
                columns={columns}
                getRowId={(row) => String(row.id)}
                caption={t('users.title')}
                tabs={tabs}
                filters={filters}
                emptyMessage={t('users.empty')}
            />
            <UserFormDialog
                open={editing !== null}
                onOpenChange={(open) => !open && setEditing(null)}
                user={editing === null || editing === 'new' ? undefined : editing}
                roles={roleOptions}
            />
        </>
    );
}
