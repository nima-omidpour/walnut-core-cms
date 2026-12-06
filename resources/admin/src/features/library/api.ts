import { queryOptions } from '@tanstack/react-query';
import { API_BASE, http } from '../../lib/http';
import type { ApiItem } from '../../types/api';
import type { LibraryItemData } from '../../types/generated';
import type { BlockNode } from '../blocks/types';

/** The two kinds of library item (task 3.3), as their API paths. */
export type LibraryKind = 'reusable-blocks' | 'page-templates';

export const libraryKeys = {
    kind: (kind: LibraryKind) => ['library', kind] as const,
};

/** Every item of a kind, with its blocks. Libraries are small, so one request is enough. */
export const libraryQuery = (kind: LibraryKind) =>
    queryOptions({
        queryKey: libraryKeys.kind(kind),
        queryFn: async (): Promise<LibraryItemData[]> =>
            (await http.get<ApiItem<LibraryItemData[]>>(`${API_BASE}/${kind}`)).data.data,
        staleTime: 60_000,
    });

export type LibraryInput = { name?: string; content?: BlockNode[] };

export async function createLibraryItem(
    kind: LibraryKind,
    input: Required<LibraryInput>,
): Promise<LibraryItemData> {
    return (await http.post<ApiItem<LibraryItemData>>(`${API_BASE}/${kind}`, input)).data.data;
}

export async function updateLibraryItem(
    kind: LibraryKind,
    id: number,
    input: LibraryInput,
): Promise<LibraryItemData> {
    return (await http.patch<ApiItem<LibraryItemData>>(`${API_BASE}/${kind}/${id}`, input)).data
        .data;
}

export async function deleteLibraryItem(kind: LibraryKind, id: number): Promise<void> {
    await http.delete(`${API_BASE}/${kind}/${id}`);
}
