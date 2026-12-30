import { useQuery, useQueryClient } from '@tanstack/react-query';
import { useCallback, useMemo, useState, type ReactNode } from 'react';
import { useTranslation } from 'react-i18next';
import { Button } from '../../components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '../../components/ui/dialog';
import { formatNumber } from '../../lib/digits';
import type { MediaData } from '../../types/generated';
import { can, useCurrentUser } from '../auth/current-user';
import type { MediaItem, MediaSource } from '../blocks/context';
import { useLocalTableState } from '../table/use-local-table-state';
import { mediaFoldersQuery, mediaItemQuery, mediaKeys, mediaSummaryQuery } from './api';
import { folderFilterOf, folderFilterValue, FolderTree, uploadFolder } from './FolderTree';
import { MediaBrowser, useMediaView } from './MediaBrowser';
import { UploadPanel } from './UploadPanel';
import { useUploads } from './use-uploads';

type Request = { multiple: boolean; anyFile: boolean; resolve: (items: MediaItem[]) => void };

/** What a block or field keeps of a chosen file. */
export function toMediaItem(media: MediaData): MediaItem {
    return { id: media.id, url: media.large_url ?? media.url, alt: media.alt ?? '' };
}

/**
 * The media library as a MediaSource for the editor: `pick` opens the picker dialog and
 * resolves with the chosen files (none when it is closed); `thumbnail` gives the preview of a
 * file already in the entry, loading it once when it is not known yet. Render `dialog` once.
 */
export function useMediaPicker(): { source: MediaSource | null; dialog: ReactNode } {
    const user = useCurrentUser();
    const queryClient = useQueryClient();
    const [request, setRequest] = useState<Request | null>(null);
    // Bumped when a preview arrives, so the editor asks for thumbnails again.
    const [version, setVersion] = useState(0);
    const allowed = can(user, 'media.view');

    const source = useMemo<MediaSource | null>(() => {
        if (!allowed) {
            return null;
        }
        return {
            pick: ({ multiple, anyFile = false }) =>
                new Promise<MediaItem[]>((resolve) => setRequest({ multiple, anyFile, resolve })),
            fileName: (id) =>
                queryClient.getQueryData<MediaData>(mediaKeys.item(id))?.original_name ?? null,
            thumbnail: (id) => {
                const key = mediaKeys.item(id);
                const known = queryClient.getQueryData<MediaData>(key);
                if (known !== undefined) {
                    return known.thumb_url ?? known.medium_url ?? null;
                }
                // Not loaded yet: load it once (a deleted file stays without a preview).
                if (queryClient.getQueryState(key) === undefined) {
                    void queryClient
                        .prefetchQuery(mediaItemQuery(id))
                        .then(() => setVersion((current) => current + 1));
                }
                return null;
            },
        };
        // `version` makes a new source so the previews render again.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [allowed, queryClient, version]);

    const finish = useCallback(
        (items: MediaData[]) => {
            for (const item of items) {
                queryClient.setQueryData(mediaKeys.item(item.id), item);
            }
            request?.resolve(items.map(toMediaItem));
            setRequest(null);
        },
        [queryClient, request],
    );

    const dialog = (
        <Dialog open={request !== null} onOpenChange={(open) => !open && finish([])}>
            <DialogContent className="flex max-h-[95vh] w-full max-w-5xl flex-col overflow-hidden">
                {request !== null && (
                    <MediaPickerBody
                        multiple={request.multiple}
                        anyFile={request.anyFile}
                        onDone={finish}
                        onCancel={() => finish([])}
                    />
                )}
            </DialogContent>
        </Dialog>
    );

    return { source, dialog };
}

function MediaPickerBody({
    multiple,
    anyFile,
    onDone,
    onCancel,
}: {
    multiple: boolean;
    anyFile: boolean;
    onDone: (items: MediaData[]) => void;
    onCancel: () => void;
}) {
    const { t, i18n } = useTranslation();
    const user = useCurrentUser();
    const canUpload = can(user, 'media.upload');
    // Image blocks and the featured image want images, so the picker starts with them.
    const { state, actions } = useLocalTableState({ filters: anyFile ? {} : { kind: 'image' } });
    const [view, setView] = useMediaView();
    const [chosen, setChosen] = useState<Map<number, MediaData>>(new Map());

    const summary = useQuery(mediaSummaryQuery);
    const folders = useQuery(mediaFoldersQuery);
    const folder = folderFilterOf(state.filters.folder);

    const toggle = useCallback(
        (media: MediaData) =>
            setChosen((current) => {
                const next = new Map(multiple ? current : []);
                if (current.has(media.id)) {
                    next.delete(media.id);
                } else {
                    next.set(media.id, media);
                }
                return next;
            }),
        [multiple],
    );

    const messages = useMemo(
        () => ({
            type: t('media.upload.badType'),
            size: t('media.upload.tooLarge'),
            empty: t('media.upload.empty'),
            failed: t('media.upload.failed'),
        }),
        [t],
    );
    // A file uploaded here is chosen at once.
    const onUploaded = useCallback(
        (media: MediaData) =>
            setChosen((current) => new Map([...(multiple ? current : []), [media.id, media]])),
        [multiple],
    );
    const uploads = useUploads({
        folderId: uploadFolder(folder),
        summary: summary.data,
        messages,
        onUploaded,
    });

    const selected = useMemo(() => new Set(chosen.keys()), [chosen]);

    return (
        <>
            <DialogHeader>
                <DialogTitle>
                    {multiple ? t('media.picker.titleMany') : t('media.picker.title')}
                </DialogTitle>
                <DialogDescription>{t('media.picker.description')}</DialogDescription>
            </DialogHeader>

            <div className="min-h-0 flex-1 overflow-y-auto">
                <div className="grid gap-4 md:grid-cols-[12rem_minmax(0,1fr)]">
                    <div className="hidden md:block">
                        <FolderTree
                            folders={folders.data ?? []}
                            value={folder}
                            onChange={(next) =>
                                actions.setFilter('folder', folderFilterValue(next))
                            }
                            canManage={false}
                        />
                    </div>
                    <div className="min-w-0 space-y-3">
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
                        <MediaBrowser
                            state={state}
                            actions={actions}
                            view={view}
                            onViewChange={setView}
                            selected={selected}
                            onItemClick={toggle}
                            selectionLabel={(media) =>
                                t('media.picker.choose', { name: media.name })
                            }
                        />
                    </div>
                </div>
            </div>

            <DialogFooter className="items-center border-t pt-3">
                <span className="me-auto text-sm text-muted-foreground" aria-live="polite">
                    {t('media.picker.chosen', { count: formatNumber(chosen.size, i18n.language) })}
                </span>
                <Button type="button" variant="outline" onClick={onCancel}>
                    {t('editor.cancel')}
                </Button>
                <Button
                    type="button"
                    disabled={chosen.size === 0}
                    onClick={() => onDone([...chosen.values()])}
                >
                    {t('media.picker.insert')}
                </Button>
            </DialogFooter>
        </>
    );
}
