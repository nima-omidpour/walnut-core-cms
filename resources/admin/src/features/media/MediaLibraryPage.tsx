import { useQuery, useQueryClient } from '@tanstack/react-query';
import { useCallback, useMemo, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { PageHeader } from '../../components/layout/PageHeader';
import type { MediaData } from '../../types/generated';
import { can, useCurrentUser } from '../auth/current-user';
import { useUrlTableState } from '../table/use-server-table';
import { mediaFoldersQuery, mediaItemQuery, mediaKeys, mediaSummaryQuery } from './api';
import { displayDigits } from '../../lib/digits';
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

                    <div className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]">
                        <MediaBrowser
                            state={state}
                            actions={actions}
                            view={view}
                            onViewChange={setView}
                            selected={selectedSet}
                            onItemClick={open}
                            selectionLabel={(media) => t('media.showDetails', { name: media.name })}
                        />
                        {selectedId !== null && selected.data !== undefined && (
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
        </>
    );
}
