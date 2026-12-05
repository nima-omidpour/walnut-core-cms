import { useQueryClient } from '@tanstack/react-query';
import { useCallback, useEffect, useRef, useState } from 'react';
import { serverMessage, validationErrors } from '../../components/form/server-errors';
import type { MediaData, MediaSummaryData } from '../../types/generated';
import { MEDIA_KEY } from './api';
import { uploadFile } from './uploader';

export type UploadStatus = 'waiting' | 'uploading' | 'done' | 'failed' | 'cancelled';

export type UploadItem = {
    key: string;
    name: string;
    size: number;
    sent: number;
    status: UploadStatus;
    error: string | null;
    media: MediaData | null;
};

/** At most this many files upload at once. */
const PARALLEL = 2;

/** The extension of a file name, lower case, or '' when it has none. */
export function extensionOf(name: string): string {
    const dot = name.lastIndexOf('.');
    return dot <= 0 ? '' : name.slice(dot + 1).toLowerCase();
}

/**
 * Why a file will not be accepted, checked before anything is sent; null when it may go.
 * The server checks everything again (content type, images, names).
 */
export function precheck(
    file: Pick<File, 'name' | 'size'>,
    summary: Pick<MediaSummaryData, 'extensions' | 'max_upload_bytes'> | undefined,
): 'type' | 'size' | 'empty' | null {
    if (file.size === 0) {
        return 'empty';
    }
    if (summary === undefined) {
        return null;
    }
    if (!summary.extensions.includes(extensionOf(file.name))) {
        return 'type';
    }
    return file.size > summary.max_upload_bytes ? 'size' : null;
}

let sequence = 0;

/**
 * The upload queue of the media library: files wait, upload two at a time with progress, and
 * stay in the list as done or failed until dismissed. `messages` turns a precheck reason into
 * text. Finished uploads refresh every media list.
 */
export function useUploads({
    folderId,
    summary,
    messages,
    onUploaded,
}: {
    folderId: number | null;
    summary: MediaSummaryData | undefined;
    messages: { type: string; size: string; empty: string; failed: string };
    onUploaded?: (media: MediaData) => void;
}) {
    const queryClient = useQueryClient();
    const [items, setItems] = useState<UploadItem[]>([]);
    const files = useRef(new Map<string, { file: File; folderId: number | null }>());
    const controllers = useRef(new Map<string, AbortController>());
    const onUploadedRef = useRef(onUploaded);
    useEffect(() => {
        onUploadedRef.current = onUploaded;
    }, [onUploaded]);

    const patch = useCallback((key: string, change: Partial<UploadItem>) => {
        setItems((current) =>
            current.map((item) => (item.key === key ? { ...item, ...change } : item)),
        );
    }, []);

    const add = useCallback(
        (list: FileList | File[]) => {
            const added: UploadItem[] = [];
            for (const file of Array.from(list)) {
                sequence += 1;
                const key = `upload-${sequence}`;
                const reason = precheck(file, summary);
                added.push({
                    key,
                    name: file.name,
                    size: file.size,
                    sent: 0,
                    status: reason === null ? 'waiting' : 'failed',
                    error: reason === null ? null : messages[reason],
                    media: null,
                });
                if (reason === null) {
                    files.current.set(key, { file, folderId });
                }
            }
            setItems((current) => [...added, ...current]);
        },
        [folderId, summary, messages],
    );

    // Starts waiting files while fewer than PARALLEL are running.
    useEffect(() => {
        const running = items.filter((item) => item.status === 'uploading').length;
        const next = items.filter((item) => item.status === 'waiting').reverse();
        for (const item of next.slice(0, Math.max(0, PARALLEL - running))) {
            const entry = files.current.get(item.key);
            if (entry === undefined) {
                continue;
            }
            const controller = new AbortController();
            controllers.current.set(item.key, controller);
            patch(item.key, { status: 'uploading' });

            uploadFile(entry.file, {
                folderId: entry.folderId,
                signal: controller.signal,
                onProgress: (sent) => patch(item.key, { sent }),
            })
                .then((media) => {
                    patch(item.key, { status: 'done', sent: item.size, media });
                    onUploadedRef.current?.(media);
                    void queryClient.invalidateQueries({ queryKey: MEDIA_KEY });
                })
                .catch((error: unknown) => {
                    if (controller.signal.aborted) {
                        patch(item.key, { status: 'cancelled' });
                        return;
                    }
                    const errors = validationErrors(error);
                    const first = errors === null ? undefined : Object.values(errors)[0]?.[0];
                    patch(item.key, {
                        status: 'failed',
                        error: first ?? serverMessage(error) ?? messages.failed,
                    });
                })
                .finally(() => {
                    files.current.delete(item.key);
                    controllers.current.delete(item.key);
                });
        }
    }, [items, patch, queryClient, messages.failed]);

    // Leaving the screen stops what is still running.
    useEffect(() => {
        const running = controllers.current;
        return () => {
            for (const controller of running.values()) {
                controller.abort();
            }
        };
    }, []);

    const cancel = useCallback(
        (key: string) => {
            const controller = controllers.current.get(key);
            if (controller !== undefined) {
                controller.abort();
            } else {
                files.current.delete(key);
                patch(key, { status: 'cancelled' });
            }
        },
        [patch],
    );

    const dismiss = useCallback((key: string) => {
        setItems((current) => current.filter((item) => item.key !== key));
    }, []);

    const clearFinished = useCallback(() => {
        setItems((current) =>
            current.filter((item) => item.status === 'waiting' || item.status === 'uploading'),
        );
    }, []);

    return { items, add, cancel, dismiss, clearFinished };
}
