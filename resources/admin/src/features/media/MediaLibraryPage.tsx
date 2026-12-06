import { useQuery, useQueryClient } from '@tanstack/react-query';
import { useCallback, useEffect, useMemo, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { serverMessage } from '../../components/form/server-errors';
import { toast } from '../../components/ui/toaster';
import { ConfirmDialog } from '../entries/ConfirmDialog';
import { PageHeader } from '../../components/layout/PageHeader';
import type { MediaData } from '../../types/generated';
import { can, useCurrentUser } from '../auth/current-user';
import { useUrlTableState } from '../table/use-server-table';
import {
    deleteMedia,
    MEDIA_KEY,
    mediaFoldersQuery,
    mediaItemQuery,
    mediaKeys,
    mediaSummaryQuery,
} from './api';
import { displayDigits } from '../../lib/digits';
import { useMediaQuery } from '../../lib/use-media-query';
import { DetailsSheet } from './DetailsSheet';
import {
    folderFilterOf,
    folderFilterValue,
    FolderTree,
    uploadFolder,
    type FolderFilter,
} from './FolderTree';
import { formatBytes } from './format';
import { MEDIA_FILTERS, MediaBrowser, useMediaView, type MediaSelection } from './MediaBrowser';
import { MediaDetails } from './MediaDetails';
import { UploadPanel } from './UploadPanel';
import { useUploads } from './use-uploads';

/**
 * The media library screen (task 1.12, docs/05): file count and storage used in the header, an
 * always-visible drop zone, the folder tree on the start side, search, type and month filters,
 * a grid or list, and the details panel on the end side.
 */
export default function MediaLibraryPage() {
    const { t, i18n } = useTranslation();
    const user = useCurrentUser();
    const canView = can(user, 'media.view');
    const canUpload = can(user, 'media.upload');
    const canFolders = can(user, 'media.folders');
    const queryClient = useQueryClient();

    const { state, actions } = useUrlTableState(MEDIA_FILTERS);
    const [view, setView] = useMediaView();
    const [selectedId, setSelectedId] = useState<number | null>(null);

    const [checked, setChecked] = useState<ReadonlyMap<number, MediaData>>(new Map());
    const wide = useMediaQuery('(min-width: 1280px)');
    const [selecting, setSelecting] = useState(false);
    const [confirmingBulk, setConfirmingBulk] = useState(false);
    const [deleting, setDeleting] = useState(false);

    const summary = useQuery({ ...mediaSummaryQuery, enabled: canView });
    const folders = useQuery({ ...mediaFoldersQuery, enabled: canView });
    const selected = useQuery({ ...mediaItemQuery(selectedId ?? 0), enabled: selectedId !== null });

    const folder = folderFilterOf(state.filters.folder);
    const messages = useMemo(
        () => ({
            type: t('media.upload.badType'),
            size: t('media.upload.tooLarge'),
            empty: t('media.upload.empty'),
            failed: t('media.upload.failed'),
        }),
        [t],
    );
    const uploads = useUploads({ folderId: uploadFolder(folder), summary: summary.data, messages });

    const open = useCallback(
        (media: MediaData) => {
            // The list already has the file: show it at once, then keep it fresh.
            queryClient.setQueryData(mediaKeys.item(media.id), media);
            setSelectedId((current) => (current === media.id ? null : media.id));
        },
        [queryClient],
    );

    const toggle = useCallback((media: MediaData) => {
        setChecked((current) => {
            const next = new Map(current);
            if (!next.delete(media.id)) {
                next.set(media.id, media);
            }
            return next;
        });
    }, []);
    const togglePage = useCallback((items: MediaData[], select: boolean) => {
        setChecked((current) => {
            const next = new Map(current);
            for (const item of items) {
                if (select) {
                    next.set(item.id, item);
                } else {
                    next.delete(item.id);
                }
            }
            return next;
        });
    }, []);
    const canDelete = can(user, 'media.delete') || can(user, 'media.delete_any');
    const checkedIds = useMemo(() => new Set(checked.keys()), [checked]);
    const deletable = useMemo(
        () => [...checked.values()].filter((item) => item.abilities.delete),
        [checked],
    );

    const deleteChecked = async () => {
        setDeleting(true);
        const results = await Promise.allSettled(deletable.map((item) => deleteMedia(item.id)));
        const failed = results.filter((result) => result.status === 'rejected');
        setDeleting(false);
        setConfirmingBulk(false);
        stopSelecting();
        await queryClient.invalidateQueries({ queryKey: MEDIA_KEY });
        if (failed.length === 0) {
            toast.success(t('media.bulk.deleted', { count: results.length }));
        } else {
            const reason: unknown = failed[0].reason;
            toast.error(serverMessage(reason) ?? t('form.unexpected'));
        }
    };

    const startSelecting = useCallback((first?: MediaData) => {
        setSelectedId(null);
        setSelecting(true);
        setChecked(first === undefined ? new Map() : new Map([[first.id, first]]));
    }, []);
    function stopSelecting() {
        setSelecting(false);
        setChecked(new Map());
    }

    // Esc leaves select mode, unless the delete confirmation is open (it closes first).
    useEffect(() => {
        if (!selecting || confirmingBulk) {
            return;
        }
        const onKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                setSelecting(false);
                setChecked(new Map());
            }
        };
        window.addEventListener('keydown', onKeyDown);
        return () => window.removeEventListener('keydown', onKeyDown);
    }, [selecting, confirmingBulk]);

    const selection: MediaSelection | undefined = selecting
        ? {
              checked: checkedIds,
              deletable: deletable.length,
              onToggle: toggle,
              onTogglePage: togglePage,
              onDelete: () => setConfirmingBulk(true),
              onCancel: stopSelecting,
          }
        : undefined;

    const selectedSet = useMemo(
        () => new Set(selectedId === null ? [] : [selectedId]),
        [selectedId],
    );

    if (!canView) {
        return (
            <p role="alert" className="text-sm text-destructive">
                {t('common.forbidden')}
            </p>
        );
    }

    const setFolder = (next: FolderFilter) => actions.setFilter('folder', folderFilterValue(next));

    return (
        <>
            <PageHeader
                title={t('media.title')}
                description={
                    summary.data === undefined
                        ? t('media.pageDescription')
                        : t('media.stats', {
                              files: displayDigits(summary.data.files, i18n.language),
                              size: formatBytes(summary.data.bytes, i18n.language),
                          })
                }
            />

            <div className="grid gap-6 lg:grid-cols-[14rem_minmax(0,1fr)]">
                <div className="lg:sticky lg:top-4 lg:self-start">
                    <FolderTree
                        folders={folders.data ?? []}
                        value={folder}
                        onChange={setFolder}
                        canManage={canFolders}
                    />
                </div>

                <div className="min-w-0 space-y-4">
                    {canUpload && (
                        <UploadPanel
                            summary={summary.data}
                            items={uploads.items}
                            onFiles={uploads.add}
                            onCancel={uploads.cancel}
                            onDismiss={uploads.dismiss}
                            onClearFinished={uploads.clearFinished}
                            compact
                        />
                    )}

                    <div
                        className={
                            selectedId !== null
                                ? 'grid grid-cols-[minmax(0,1fr)] gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]'
                                : undefined
                        }
                    >
                        <MediaBrowser
                            state={state}
                            actions={actions}
                            view={view}
                            onViewChange={setView}
                            selected={selectedSet}
                            onItemClick={open}
                            selectionLabel={(media) => t('media.showDetails', { name: media.name })}
                            selection={selection}
                            onStartSelect={canDelete ? startSelecting : undefined}
                        />
                        {selectedId !== null && selected.data !== undefined && wide && (
                            <div className="xl:sticky xl:top-4 xl:self-start">
                                <MediaDetails
                                    key={selected.data.id}
                                    media={selected.data}
                                    folders={folders.data ?? []}
                                    canUpload={canUpload}
                                    onClose={() => setSelectedId(null)}
                                    onDeleted={() => setSelectedId(null)}
                                    onCropped={(copy) => open(copy)}
                                />
                            </div>
                        )}
                    </div>
                </div>
            </div>

            {!wide && selected.data !== undefined && (
                <DetailsSheet
                    open={selectedId !== null}
                    title={selected.data.name}
                    onClose={() => setSelectedId(null)}
                >
                    {selectedId !== null && (
                        <MediaDetails
                            key={selected.data.id}
                            media={selected.data}
                            folders={folders.data ?? []}
                            canUpload={canUpload}
                            onClose={() => setSelectedId(null)}
                            onDeleted={() => setSelectedId(null)}
                            onCropped={(copy) => open(copy)}
                        />
                    )}
                </DetailsSheet>
            )}

            <ConfirmDialog
                open={confirmingBulk}
                onOpenChange={setConfirmingBulk}
                title={t('media.bulk.deleteTitle', {
                    count: displayDigits(deletable.length, i18n.language),
                })}
                description={t('media.details.deleteDescription')}
                confirmLabel={t('media.details.confirmDelete')}
                busy={deleting}
                onConfirm={() => void deleteChecked()}
            />
        </>
    );
}
