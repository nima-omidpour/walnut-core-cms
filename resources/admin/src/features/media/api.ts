import { keepPreviousData, queryOptions, useQuery } from '@tanstack/react-query';
import { API_BASE, http } from '../../lib/http';
import type { ApiItem, ApiPage } from '../../types/api';
import type {
    MediaData,
    MediaFolderData,
    MediaSummaryData,
    MediaUploadData,
} from '../../types/generated';
import { toQueryParams, type TableState } from '../table/table-state';

const media = `${API_BASE}/media`;
const folders = `${media}/folders`;
const uploads = `${media}/uploads`;

/** Every media query starts with this key, so one invalidation refreshes them all. */
export const MEDIA_KEY = ['media'] as const;

export const mediaKeys = {
    list: (params: Record<string, string | number>) => [...MEDIA_KEY, 'list', params] as const,
    item: (id: number) => [...MEDIA_KEY, 'item', id] as const,
    summary: [...MEDIA_KEY, 'summary'] as const,
    folders: [...MEDIA_KEY, 'folders'] as const,
};

export const mediaSummaryQuery = queryOptions({
    queryKey: mediaKeys.summary,
    queryFn: async (): Promise<MediaSummaryData> =>
        (await http.get<ApiItem<MediaSummaryData>>(`${media}/summary`)).data.data,
    staleTime: 60_000,
});

export const mediaFoldersQuery = queryOptions({
    queryKey: mediaKeys.folders,
    queryFn: async (): Promise<MediaFolderData[]> =>
        (await http.get<ApiItem<MediaFolderData[]>>(folders)).data.data,
});

export const mediaItemQuery = (id: number) =>
    queryOptions({
        queryKey: mediaKeys.item(id),
        queryFn: async (): Promise<MediaData> =>
            (await http.get<ApiItem<MediaData>>(`${media}/${id}`)).data.data,
        staleTime: 5 * 60_000,
        retry: false,
    });

/** Images uploaded in the last few minutes whose WebP sizes are still being made. */
export function isCreatingSizes(item: MediaData, now = Date.now()): boolean {
    if (item.kind !== 'image' || item.thumb_url !== null || item.created_at === null) {
        return false;
    }
    return now - new Date(item.created_at).getTime() < 10 * 60_000;
}

/**
 * A page of the library for a table state. While a recent image is still waiting for its
 * WebP sizes the page is fetched again every few seconds, so the grid fills in by itself.
 */
export function useMediaPage(state: TableState, enabled = true) {
    const params = toQueryParams(state);
    return useQuery({
        queryKey: mediaKeys.list(params),
        queryFn: async () => (await http.get<ApiPage<MediaData>>(media, { params })).data,
        placeholderData: keepPreviousData,
        retry: false,
        enabled,
        refetchInterval: (query) =>
            query.state.data?.data.some((item) => isCreatingSizes(item)) === true ? 5000 : false,
    });
}

export type MediaInput = {
    name?: string;
    alt?: string | null;
    caption?: string | null;
    folder_id?: number | null;
};

export async function updateMedia(id: number, input: MediaInput): Promise<MediaData> {
    return (await http.patch<ApiItem<MediaData>>(`${media}/${id}`, input)).data.data;
}

export async function deleteMedia(id: number): Promise<void> {
    await http.delete(`${media}/${id}`);
}

export async function createFolder(
    name: string,
    parentId: number | null,
): Promise<MediaFolderData> {
    return (await http.post<ApiItem<MediaFolderData>>(folders, { name, parent_id: parentId })).data
        .data;
}

export async function updateFolder(
    id: number,
    input: { name?: string; parent_id?: number | null },
): Promise<MediaFolderData> {
    return (await http.patch<ApiItem<MediaFolderData>>(`${folders}/${id}`, input)).data.data;
}

export async function deleteFolder(id: number): Promise<void> {
    await http.delete(`${folders}/${id}`);
}

export async function startUpload(input: {
    name: string;
    size: number;
    folder_id: number | null;
}): Promise<MediaUploadData> {
    return (await http.post<ApiItem<MediaUploadData>>(uploads, input)).data.data;
}

export async function sendChunk(
    uploadId: string,
    index: number,
    chunk: Blob,
    signal?: AbortSignal,
): Promise<MediaUploadData> {
    const body = new FormData();
    body.append('index', String(index));
    body.append('chunk', chunk, 'chunk');
    return (
        await http.post<ApiItem<MediaUploadData>>(`${uploads}/${uploadId}/chunks`, body, { signal })
    ).data.data;
}

export async function completeUpload(uploadId: string): Promise<MediaData> {
    return (await http.post<ApiItem<MediaData>>(`${uploads}/${uploadId}/complete`)).data.data;
}

export async function cancelUpload(uploadId: string): Promise<void> {
    await http.delete(`${uploads}/${uploadId}`);
}
