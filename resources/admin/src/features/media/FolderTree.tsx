import { useMutation, useQueryClient } from '@tanstack/react-query';
import { Folder, FolderOpen, FolderPlus, Images, Pencil, Trash2 } from 'lucide-react';
import { useMemo, useState, type FormEvent } from 'react';
import { useTranslation } from 'react-i18next';
import { serverMessage, validationErrors } from '../../components/form/server-errors';
import { Button } from '../../components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '../../components/ui/dialog';
import { Input } from '../../components/ui/input';
import { toast } from '../../components/ui/toaster';
import { formatNumber } from '../../lib/digits';
import { cn } from '../../lib/utils';
import type { MediaFolderData } from '../../types/generated';
import { ConfirmDialog } from '../entries/ConfirmDialog';
import { createFolder, deleteFolder, MEDIA_KEY, updateFolder } from './api';

/** Which files are shown: all of them, the top level only, or one folder. */
export type FolderFilter = 'all' | 'root' | number;

export type FlatFolder = MediaFolderData & { depth: number };

/** The folder filter as a table filter holds it ('root' or an id; nothing means every file). */
export function folderFilterOf(value: string | undefined): FolderFilter {
    if (value === undefined) {
        return 'all';
    }
    if (value === 'root') {
        return 'root';
    }
    const id = Number(value);
    return Number.isInteger(id) && id > 0 ? id : 'all';
}

/** The table filter value for a folder filter ('' clears it). */
export function folderFilterValue(filter: FolderFilter): string {
    return filter === 'all' ? '' : String(filter);
}

/** Uploads made while this folder is shown go into it (the top level otherwise). */
export function uploadFolder(filter: FolderFilter): number | null {
    return typeof filter === 'number' ? filter : null;
}

/** Folders in tree order (depth first, by name), each with its depth. */
export function flattenFolders(folders: MediaFolderData[]): FlatFolder[] {
    const ids = new Set(folders.map((folder) => folder.id));
    const children = new Map<number | null, MediaFolderData[]>();
    for (const folder of folders) {
        const parent =
            folder.parent_id !== null && ids.has(folder.parent_id) ? folder.parent_id : null;
        children.set(parent, [...(children.get(parent) ?? []), folder]);
    }

    const result: FlatFolder[] = [];
    const seen = new Set<number>();
    const walk = (parent: number | null, depth: number) => {
        const list = [...(children.get(parent) ?? [])].sort((a, b) =>
            a.name.localeCompare(b.name, 'fa'),
        );
        for (const folder of list) {
            if (seen.has(folder.id)) {
                continue;
            }
            seen.add(folder.id);
            result.push({ ...folder, depth });
            walk(folder.id, depth + 1);
        }
    };
    walk(null, 0);
    return result;
}

export function FolderTree({
    folders,
    value,
    onChange,
    canManage,
}: {
    folders: MediaFolderData[];
    value: FolderFilter;
    onChange: (value: FolderFilter) => void;
    canManage: boolean;
}) {
    const { t, i18n } = useTranslation();
    const queryClient = useQueryClient();
    const flat = useMemo(() => flattenFolders(folders), [folders]);
    const selected =
        typeof value === 'number' ? flat.find((folder) => folder.id === value) : undefined;

    const [naming, setNaming] = useState<{ mode: 'create' | 'rename'; folder?: FlatFolder } | null>(
        null,
    );
    const [deleting, setDeleting] = useState<FlatFolder | null>(null);

    const remove = useMutation({
        mutationFn: (folder: FlatFolder) => deleteFolder(folder.id),
        onSuccess: async (_, folder) => {
            setDeleting(null);
            if (value === folder.id) {
                onChange(folder.parent_id ?? 'root');
            }
            toast.success(t('media.folders.deleted'));
            await queryClient.invalidateQueries({ queryKey: MEDIA_KEY });
        },
        onError: (error) => toast.error(serverMessage(error) ?? t('form.unexpected')),
    });

    const item = (
        key: string,
        label: string,
        icon: typeof Folder,
        target: FolderFilter,
        depth = 0,
        count?: number,
    ) => {
        const Icon = icon;
        const active = value === target;
        return (
            <li key={key}>
                <button
                    type="button"
                    aria-current={active ? 'true' : undefined}
                    onClick={() => onChange(target)}
                    style={{ paddingInlineStart: `${depth * 16 + 8}px` }}
                    className={cn(
                        'flex min-h-9 w-full items-center gap-2 rounded-md pe-2 text-start text-sm',
                        active
                            ? 'bg-accent font-medium text-accent-foreground'
                            : 'hover:bg-accent/60',
                    )}
                >
                    <Icon className="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
                    <span className="min-w-0 flex-1 truncate">{label}</span>
                    {count !== undefined && count > 0 && (
                        <span className="text-xs text-muted-foreground">
                            {formatNumber(count, i18n.language)}
                        </span>
                    )}
                </button>
            </li>
        );
    };

    return (
        <nav aria-label={t('media.folders.label')} className="space-y-2">
            <ul className="space-y-0.5">
                {item('all', t('media.folders.all'), Images, 'all')}
                {item('root', t('media.folders.root'), Folder, 'root')}
                {flat.map((folder) =>
                    item(
                        `f${folder.id}`,
                        folder.name,
                        value === folder.id ? FolderOpen : Folder,
                        folder.id,
                        folder.depth + 1,
                        folder.media_count,
                    ),
                )}
            </ul>

            {canManage && (
                <div className="flex flex-wrap gap-1 border-t pt-2">
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        onClick={() => setNaming({ mode: 'create' })}
                    >
                        <FolderPlus className="size-4" aria-hidden="true" />
                        {t('media.folders.create')}
                    </Button>
                    {selected !== undefined && (
                        <>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                aria-label={t('media.folders.rename', { name: selected.name })}
                                title={t('media.folders.rename', { name: selected.name })}
                                onClick={() => setNaming({ mode: 'rename', folder: selected })}
                            >
                                <Pencil className="size-4" aria-hidden="true" />
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                className="text-destructive"
                                aria-label={t('media.folders.delete', { name: selected.name })}
                                title={t('media.folders.delete', { name: selected.name })}
                                onClick={() => setDeleting(selected)}
                            >
                                <Trash2 className="size-4" aria-hidden="true" />
                            </Button>
                        </>
                    )}
                </div>
            )}

            <FolderNameDialog
                state={naming}
                parentId={typeof value === 'number' ? value : null}
                parentName={selected?.name ?? null}
                onClose={() => setNaming(null)}
                onCreated={(folder) => onChange(folder.id)}
            />
            <ConfirmDialog
                open={deleting !== null}
                onOpenChange={(open) => !open && setDeleting(null)}
                title={t('media.folders.deleteTitle', { name: deleting?.name ?? '' })}
                description={t('media.folders.deleteDescription')}
                confirmLabel={t('media.folders.confirmDelete')}
                busy={remove.isPending}
                onConfirm={() => deleting !== null && remove.mutate(deleting)}
            />
        </nav>
    );
}

function FolderNameDialog({
    state,
    parentId,
    parentName,
    onClose,
    onCreated,
}: {
    state: { mode: 'create' | 'rename'; folder?: FlatFolder } | null;
    parentId: number | null;
    parentName: string | null;
    onClose: () => void;
    onCreated: (folder: MediaFolderData) => void;
}) {
    const { t } = useTranslation();
    const queryClient = useQueryClient();
    const [name, setName] = useState('');
    const [error, setError] = useState<string | null>(null);
    const [busy, setBusy] = useState(false);
    const [openKey, setOpenKey] = useState<string | null>(null);

    // Reset the field each time the dialog opens for a different purpose.
    const key = state === null ? null : `${state.mode}-${state.folder?.id ?? 'new'}`;
    if (key !== openKey) {
        setOpenKey(key);
        setName(state?.mode === 'rename' ? (state.folder?.name ?? '') : '');
        setError(null);
    }

    const submit = async (event: FormEvent) => {
        event.preventDefault();
        if (state === null) {
            return;
        }
        if (name.trim() === '') {
            setError(t('media.folders.nameRequired'));
            return;
        }
        setBusy(true);
        try {
            if (state.mode === 'create') {
                onCreated(await createFolder(name.trim(), parentId));
            } else if (state.folder !== undefined) {
                await updateFolder(state.folder.id, { name: name.trim() });
            }
            await queryClient.invalidateQueries({ queryKey: MEDIA_KEY });
            onClose();
        } catch (failure) {
            const errors = validationErrors(failure);
            setError(errors?.name?.[0] ?? serverMessage(failure) ?? t('form.unexpected'));
        } finally {
            setBusy(false);
        }
    };

    return (
        <Dialog open={state !== null} onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="w-full max-w-sm">
                <DialogHeader>
                    <DialogTitle>
                        {state?.mode === 'rename'
                            ? t('media.folders.renameTitle')
                            : parentName === null
                              ? t('media.folders.createTitle')
                              : t('media.folders.createIn', { name: parentName })}
                    </DialogTitle>
                </DialogHeader>
                <form onSubmit={(event) => void submit(event)} className="space-y-3" noValidate>
                    <div className="space-y-1.5">
                        <label htmlFor="media-folder-name" className="block text-sm font-medium">
                            {t('media.folders.name')}
                        </label>
                        <Input
                            id="media-folder-name"
                            value={name}
                            maxLength={100}
                            autoFocus
                            aria-invalid={error !== null}
                            aria-describedby={error !== null ? 'media-folder-error' : undefined}
                            onChange={(event) => setName(event.target.value)}
                        />
                        {error !== null && (
                            <p
                                id="media-folder-error"
                                role="alert"
                                className="text-sm text-destructive"
                            >
                                {error}
                            </p>
                        )}
                    </div>
                    <DialogFooter>
                        <Button type="button" variant="outline" onClick={onClose}>
                            {t('editor.cancel')}
                        </Button>
                        <Button type="submit" disabled={busy}>
                            {t('common.save')}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
