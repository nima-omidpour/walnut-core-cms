import { isAxiosError } from 'axios';
import type { MediaData, MediaUploadData } from '../../types/generated';
import { cancelUpload, completeUpload, sendChunk, startUpload } from './api';

/** One chunk of a file: its number and byte range. */
export type ChunkRange = { index: number; start: number; end: number };

/**
 * The chunks still to send for a file of `size` bytes, starting after the `received` bytes the
 * server already has. Every chunk is `chunkSize` bytes except the last (ADR 0008).
 */
export function chunkRanges(size: number, chunkSize: number, received = 0): ChunkRange[] {
    if (size <= 0 || chunkSize <= 0) {
        return [];
    }
    const ranges: ChunkRange[] = [];
    for (
        let start = Math.floor(received / chunkSize) * chunkSize;
        start < size;
        start += chunkSize
    ) {
        ranges.push({ index: start / chunkSize, start, end: Math.min(start + chunkSize, size) });
    }
    return ranges;
}

/** Whether a failed chunk is worth sending again: network trouble or a server hiccup, not a refusal. */
export function isRetryable(error: unknown): boolean {
    if (!isAxiosError(error)) {
        return false;
    }
    if (error.code === 'ERR_CANCELED') {
        return false;
    }
    const status = error.response?.status;
    return status === undefined || status === 408 || status === 429 || status >= 500;
}

export type UploadOptions = {
    folderId: number | null;
    /** Bytes the server has, after each chunk. */
    onProgress?: (sent: number, total: number) => void;
    signal?: AbortSignal;
    /** Attempts per chunk (the first try included). */
    attempts?: number;
    /** Waits between attempts; replaced in tests. */
    wait?: (ms: number) => Promise<void>;
};

const sleep = (ms: number) => new Promise<void>((resolve) => setTimeout(resolve, ms));

/**
 * Uploads one file in chunks: start, send the chunks in order, complete. Every file goes this
 * way, whatever its size, so the server's limits (chunk size, host upload limit) always fit.
 * A chunk that fails for a network or server reason is sent again (by default 3 tries, waiting
 * 1 s then 2 s); a refusal (422) or a cancel stops at once and drops the upload on the server.
 */
export async function uploadFile(file: File, options: UploadOptions): Promise<MediaData> {
    const { folderId, onProgress, signal, attempts = 3, wait = sleep } = options;

    let upload: MediaUploadData = await startUpload({
        name: file.name,
        size: file.size,
        folder_id: folderId,
    });
    onProgress?.(upload.received, file.size);

    try {
        for (const range of chunkRanges(file.size, upload.chunk_size, upload.received)) {
            for (let attempt = 1; ; attempt++) {
                signal?.throwIfAborted();
                try {
                    upload = await sendChunk(
                        upload.id,
                        range.index,
                        file.slice(range.start, range.end),
                        signal,
                    );
                    break;
                } catch (error) {
                    if (attempt >= attempts || !isRetryable(error)) {
                        throw error;
                    }
                    await wait(1000 * attempt);
                }
            }
            onProgress?.(upload.received, file.size);
        }

        signal?.throwIfAborted();
        return await completeUpload(upload.id);
    } catch (error) {
        // A refused file is already gone on the server; anything else leaves an upload to drop.
        void cancelUpload(upload.id).catch(() => undefined);
        throw error;
    }
}
