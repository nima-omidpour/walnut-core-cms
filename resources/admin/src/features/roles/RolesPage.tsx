import { Plus } from 'lucide-react';
import { useMemo, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { PageHeader } from '../../components/layout/PageHeader';
import { Button } from '../../components/ui/button';
import { displayDigits } from '../../lib/digits';
import { API_BASE } from '../../lib/http';
import type { RoleData } from '../../types/generated';
import { can, useCurrentUser } from '../auth/current-user';
import { DataTable, dataColumnHelper, type FilterConfig } from '../table/DataTable';
import { useServerTable } from '../table/use-server-table';
import { roleLabel } from './labels';
import { RoleFormDialog } from './RoleForm';

const ROLE_FILTER_KEYS = ['search'];
const helper = dataColumnHelper<RoleData>();

export default function RolesPage() {
    const { t, i18n } = useTranslation();
    const user = useCurrentUser();
    const canView = can(user, 'roles.view');
    const canCreate = can(user, 'roles.create');
    const canUpdate = can(user, 'roles.update');

    const table = useServerTable<RoleData>({
        queryKey: 'roles',
        endpoint: `${API_BASE}/roles`,
        filterKeys: ROLE_FILTER_KEYS,
        enabled: canView,
    });

    // null: closed; 'new': creating; otherwise the role being edited.
    const [editing, setEditing] = useState<RoleData | 'new' | null>(null);

    const filters = useMemo<FilterConfig[]>(
        () => [{ key: 'search', label: t('roles.search'), type: 'text' }],
        [t],
    );

    const columns = useMemo(
        () =>
            helper.columns([
                helper.accessor('name', {
                    header: t('roles.name'),
                    meta: { sortKey: 'name', className: 'text-start' },
                    cell: ({ row }) => {
                        const { name } = row.original;
                        const label = roleLabel(name, t);
                        return (
                            <span className="flex flex-wrap items-baseline gap-x-2">
                                {canUpdate ? (
                                    <button
                                        type="button"
                                        className="font-medium text-primary underline-offset-4 hover:underline"
                                        onClick={() => setEditing(row.original)}
                                    >
                                        {label}
                                    </button>
                                ) : (
                                    label
                                )}
                                {/* The stored name, which the search and the form use. */}
                                {label !== name && (
                                    <span dir="ltr" className="text-xs text-muted-foreground">
                                        {name}
                                    </span>
                                )}
                            </span>
                        );
                    },
                }),
                helper.accessor('level', {
                    header: t('roles.level'),
                    meta: { sortKey: 'level' },
                    cell: ({ row }) => displayDigits(row.original.level, i18n.language),
                }),
                helper.accessor('users_count', {
                    header: t('roles.users'),
                    cell: ({ row }) => displayDigits(row.original.users_count, i18n.language),
                }),
                helper.accessor((row) => row.permissions.length, {
                    id: 'permissionCount',
                    header: t('roles.permissions'),
                    cell: ({ row }) =>
                        displayDigits(row.original.permissions.length, i18n.language),
                }),
                helper.accessor('requires_two_factor', {
                    header: t('twoFactor.column'),
                    cell: ({ row }) =>
                        row.original.requires_two_factor
                            ? t('twoFactor.required')
                            : t('twoFactor.optional'),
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
                title={t('roles.title')}
                description={t('roles.description')}
                actions={
                    canCreate ? (
                        <Button onClick={() => setEditing('new')}>
                            <Plus className="size-[18px]" aria-hidden="true" />
                            {t('roles.create')}
                        </Button>
                    ) : undefined
                }
            />
            <DataTable
                table={table}
                columns={columns}
                getRowId={(row) => String(row.id)}
                caption={t('roles.title')}
                filters={filters}
                emptyMessage={t('roles.empty')}
            />
            <RoleFormDialog
                open={editing !== null}
                onOpenChange={(open) => !open && setEditing(null)}
                role={editing === null || editing === 'new' ? undefined : editing}
            />
        </>
    );
}
