import { API_BASE, http } from '../../lib/http';
import type { ApiItem } from '../../types/api';
import type { RedirectData, RedirectImportResultData } from '../../types/generated';

/** Redirects and the 404 log (docs/04, task 1.17). Both lists are DataTables over these endpoints. */
export const REDIRECTS_ENDPOINT = `${API_BASE}/redirects`;
export const NOT_FOUND_ENDPOINT = `${API_BASE}/not-found-log`;

/** Query keys of the two lists, for refreshing after a change. */
export const REDIRECTS_KEY = 'redirects';
export const NOT_FOUND_KEY = 'not-found-log';

export const STATUS_CODES = [301, 302] as const;
export type RedirectStatus = (typeof STATUS_CODES)[number];

export type RedirectInput = {
    from_path: string;
    to_path: string;
    status_code: RedirectStatus;
};

export async function createRedirect(input: RedirectInput): Promise<RedirectData> {
    return (await http.post<ApiItem<RedirectData>>(REDIRECTS_ENDPOINT, input)).data.data;
}

export async function updateRedirect(id: number, input: RedirectInput): Promise<RedirectData> {
    return (await http.patch<ApiItem<RedirectData>>(`${REDIRECTS_ENDPOINT}/${id}`, input)).data
        .data;
}

/** Deletes redirects by id; answers how many went. */
export async function deleteRedirects(ids: number[]): Promise<number> {
    return (
        await http.post<ApiItem<{ deleted: number }>>(`${REDIRECTS_ENDPOINT}/bulk`, {
            action: 'delete',
            ids,
        })
    ).data.data.deleted;
}

export async function importRedirects(file: File): Promise<RedirectImportResultData> {
    const body = new FormData();
    body.append('file', file);
    return (
        await http.post<ApiItem<RedirectImportResultData>>(`${REDIRECTS_ENDPOINT}/import`, body)
    ).data.data;
}

export async function removeNotFound(id: number): Promise<void> {
    await http.delete(`${NOT_FOUND_ENDPOINT}/${id}`);
}

export async function clearNotFound(): Promise<void> {
    await http.delete(NOT_FOUND_ENDPOINT);
}

/** A path of this site (`/x`, not `//host`) or an http(s) address; the server checks the rest. */
export function isRedirectTarget(value: string): boolean {
    const text = value.trim();
    return (text.startsWith('/') && !text.startsWith('//')) || /^https?:\/\/\S+$/i.test(text);
}
