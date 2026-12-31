import { useQuery, useQueryClient } from '@tanstack/react-query';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import { lazy, Suspense, useMemo, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { serverMessage } from '../../components/form/server-errors';
import { PageHeader } from '../../components/layout/PageHeader';
import { Button } from '../../components/ui/button';
import { toast } from '../../components/ui/toaster';
import { formatDate } from '../../lib/jalali';
import { onTabListKeyDown } from '../../lib/tab-keys';
import { cn } from '../../lib/utils';
import type { LibraryItemData } from '../../types/generated';
import { can, useCurrentUser } from '../auth/current-user';
import { blockTypesQuery } from '../blocks/api';
import { plainTextOfBlocks } from '../blocks/library-preview';
import { ConfirmDialog } from '../entries/ConfirmDialog';
import { useMediaPicker } from '../media/MediaPicker';
import { deleteLibraryItem, libraryKeys, libraryQuery, type LibraryKind } from './api';

// Brings the block editor along, which the list itself does not need.
const LibraryItemDialog = lazy(() => import('./LibraryItemDialog'));

const KINDS: LibraryKind[] = ['reusable-blocks', 'page-templates'];

/**
 * The content library (task 3.3, docs/05): reusable blocks (edit once, every page that uses
 * them changes) and page templates (copied into a new page). Reading needs `content.view`,
 * adding `content.create`, changing and deleting `content.update_any`; the server checks each.
 */
export default function LibraryPage() {
    const { t, i18n } = useTranslation();
    const user = useCurrentUser();
    const queryClient = useQueryClient();
    const canView = can(user, 'content.view');
    const canCreate = can(user, 'content.create');
    const canChange = can(user, 'content.update_any');
    const picker = useMediaPicker();

    const [kind, setKind] = useState<LibraryKind>('reusable-blocks');
    const [editing, setEditing] = useState<{ item: LibraryItemData | null; key: number } | null>(
        null,
    );
    const [deleting, setDeleting] = useState<LibraryItemData | null>(null);
    const [busy, setBusy] = useState(false);

    const items = useQuery({ ...libraryQuery(kind), enabled: canView });
    const reusable = useQuery({ ...libraryQuery('reusable-blocks'), enabled: canView });
    const blockTypes = useQuery({ ...blockTypesQuery, enabled: canView });
    const permissions = useMemo(() => new Set(user?.permissions ?? []), [user?.permissions]);

    if (!canView) {
        return (
            <p role="alert" className="text-sm text-destructive">
                {t('common.forbidden')}
            </p>
        );
    }

    async function confirmDelete() {
        if (deleting === null) {
            return;
        }
        setBusy(true);
        try {
            await deleteLibraryItem(kind, deleting.id);
            await queryClient.invalidateQueries({ queryKey: libraryKeys.kind(kind) });
            toast.success(t('library.deleted'));
        } catch (error) {
            // A reusable block that is still used says where: "used in 2 entries".
            toast.error(serverMessage(error) ?? t('form.unexpected'));
        } finally {
            setBusy(false);
            setDeleting(null);
        }
    }

    const list = items.data ?? [];

    return (
        <>
            <PageHeader
                title={t('library.title')}
                description={t('library.description')}
                actions={
                    canCreate ? (
                        <Button onClick={() => setEditing({ item: null, key: Date.now() })}>
                            <Plus className="size-[18px]" aria-hidden="true" />
                            {t(`library.new.${kind}`)}
                        </Button>
                    ) : undefined
                }
            />

            <div
                role="tablist"
                aria-label={t('library.title')}
                onKeyDown={onTabListKeyDown}
                className="mb-4 flex gap-1 border-b"
            >
                {KINDS.map((value) => (
                    <button
                        key={value}
                        id={`library-tab-${value}`}
                        type="button"
                        role="tab"
                        aria-selected={kind === value}
                        tabIndex={kind === value ? 0 : -1}
                        aria-controls="library-panel"
                        onClick={() => setKind(value)}
                        className={cn(
                            '-mb-px min-h-11 border-b-2 px-4 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
                            kind === value
                                ? 'border-primary font-semibold text-foreground'
                                : 'border-transparent text-muted-foreground hover:text-foreground',
                        )}
                    >
                        {t(`library.tabs.${value}`)}
                    </button>
                ))}
            </div>

            <div id="library-panel" role="tabpanel" aria-labelledby={`library-tab-${kind}`}>
                {items.isPending ? (
                    <p className="text-sm text-muted-foreground" role="status">
                        {t('editor.loading')}
                    </p>
                ) : list.length === 0 ? (
                    <p className="rounded-lg border border-dashed p-8 text-center text-sm text-muted-foreground">
                        {t(`library.empty.${kind}`)}
                    </p>
                ) : (
                    <ul className="divide-y rounded-lg border bg-card">
                        {list.map((item) => (
                            <li key={item.id} className="flex flex-wrap items-center gap-3 p-4">
                                <div className="min-w-0 flex-1">
                                    <p className="font-medium">{item.name}</p>
                                    <p
                                        className="truncate text-sm text-muted-foreground"
                                        dir="auto"
                                    >
                                        {plainTextOfBlocks(item.content, 100) || '—'}
                                    </p>
                                    <p className="mt-1 text-xs text-muted-foreground">
                                        {item.author?.name !== undefined &&
                                            `${item.author.name} · `}
                                        {item.updated_at !== null &&
                                            formatDate(item.updated_at, i18n.language, {
                                                withTime: true,
                                            })}
                                    </p>
                                </div>
                                {canChange && (
                                    <div className="flex gap-1">
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            aria-label={t('library.editItem', { name: item.name })}
                                            title={t('library.editItem', { name: item.name })}
                                            onClick={() => setEditing({ item, key: item.id })}
                                        >
                                            <Pencil className="size-4" aria-hidden="true" />
                                        </Button>
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            className="text-destructive hover:text-destructive"
                                            aria-label={t('library.deleteItem', {
                                                name: item.name,
                                            })}
                                            title={t('library.deleteItem', { name: item.name })}
                                            onClick={() => setDeleting(item)}
                                        >
                                            <Trash2 className="size-4" aria-hidden="true" />
                                        </Button>
                                    </div>
                                )}
                            </li>
                        ))}
                    </ul>
                )}
            </div>

            {editing !== null && blockTypes.data !== undefined && (
                <Suspense>
                    <LibraryItemDialog
                        key={`${kind}:${editing.key}`}
                        kind={kind}
                        item={editing.item}
                        open
                        onOpenChange={(open) => !open && setEditing(null)}
                        onSaved={() => {
                            void queryClient.invalidateQueries({
                                queryKey: libraryKeys.kind(kind),
                            });
                            toast.success(t('library.saved'));
                        }}
                        definitions={blockTypes.data}
                        media={picker.source}
                        permissions={permissions}
                        // A template may use reusable blocks; a reusable block may not hold one.
                        library={
                            kind === 'page-templates'
                                ? { reusableBlocks: reusable.data ?? [] }
                                : null
                        }
                    />
                </Suspense>
            )}
            <ConfirmDialog
                open={deleting !== null}
                onOpenChange={(open) => !open && setDeleting(null)}
                title={t('library.deleteTitle', { name: deleting?.name ?? '' })}
                description={t(`library.deleteDescription.${kind}`)}
                confirmLabel={t('library.delete')}
                busy={busy}
                onConfirm={() => void confirmDelete()}
            />
            {picker.dialog}
        </>
    );
}
