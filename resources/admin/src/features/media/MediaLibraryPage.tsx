import { useQuery, useQueryClient } from '@tanstack/react-query';
import { CheckSquare, Trash2, X } from 'lucide-react';
import { useCallback, useMemo, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { serverMessage } from '../../components/form/server-errors';
import { Button } from '../../components/ui/button';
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
import { MEDIA_FILTERS, MediaBrowser, useMediaView } from './MediaBrowser';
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

    const startSelecting = () => {
        setSelectedId(null);
        setSelecting(true);
    };
    const stopSelecting = () => {
        setSelecting(false);
        setChecked(new Map());
    };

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

                    {selecting && (
                        <div
                            role="region"
                            aria-label={t('media.bulk.label')}
                            className="flex flex-wrap items-center gap-2 rounded-lg border bg-muted/50 px-3 py-2 text-sm"
                        >
                            <span className="font-medium">
                                {checked.size === 0
                                    ? t('media.bulk.hint')
                                    : t('media.bulk.count', {
                                          count: displayDigits(checked.size, i18n.language),
                                      })}
                            </span>
                            {deletable.length > 0 && (
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    className="text-destructive"
                                    onClick={() => setConfirmingBulk(true)}
                                >
                                    <Trash2 className="size-4" aria-hidden="true" />
                                    {t('media.bulk.delete')}
                                </Button>
                            )}
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                className="ms-auto"
                                onClick={stopSelecting}
                            >
                                <X className="size-4" aria-hidden="true" />
                                {t('media.bulk.cancel')}
                            </Button>
                        </div>
                    )}

                    {!selecting && canDelete && (
                        <div className="flex">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={startSelecting}
                            >
                                <CheckSquare className="size-4" aria-hidden="true" />
                                {t('media.bulk.select')}
                            </Button>
                        </div>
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
                            onItemClick={selecting ? toggle : open}
                            selectionLabel={(media) => t('media.showDetails', { name: media.name })}
                            selecting={selecting}
                            checked={checkedIds}
                            onToggle={toggle}
                            onTogglePage={togglePage}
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
