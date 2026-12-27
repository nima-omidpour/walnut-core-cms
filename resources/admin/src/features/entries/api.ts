import { queryOptions } from '@tanstack/react-query';
import { isAxiosError } from 'axios';
import { API_BASE, http } from '../../lib/http';
import type { ApiError, ApiItem } from '../../types/api';
import type {
    AutosaveResultData,
    EntryAutosaveData,
    EntryData,
    EntryPreviewLinkData,
    Locale,
    RevisionData,
    RevisionDetailData,
    SeoMetaData,
    TaxonomyData,
    TranslationOverviewData,
} from '../../types/generated';
import type { EntryType } from '../content-types/api';

/** What the editor sends on save and autosave (PATCH and PUT .../autosave take the same body). */
export type EntryInput = {
    title: string;
    slug: string | null;
    excerpt: string | null;
    content: unknown[];
    fields: Record<string, unknown> | null;
    /** The theme template, null for the default; sent only for types that offer templates. */
    template?: string | null;
    terms: number[];
    /** Search engine overrides; null fields use the defaults (task 1.16). */
    seo: SeoMetaData;
    /** The updated_at the editor loaded; the server answers 409 if someone saved since. */
    updated_at?: string | null;
};

const entries = `${API_BASE}/entries`;

export const entryKeys = {
    entry: (id: number) => ['entries', id] as const,
    translations: (id: number) => ['entries', id, 'translations'] as const,
    autosave: (id: number) => ['entries', id, 'autosave'] as const,
    revisions: (id: number) => ['entries', id, 'revisions'] as const,
    revision: (id: number, revisionId: number) => ['entries', id, 'revisions', revisionId] as const,
};

export const entryQuery = (id: number) =>
    queryOptions({
        queryKey: entryKeys.entry(id),
        queryFn: async (): Promise<EntryData> =>
            (await http.get<ApiItem<EntryData>>(`${entries}/${id}`)).data.data,
        // The editor owns this data while it is open: never refetch it under the user's feet.
        staleTime: Infinity,
        refetchOnWindowFocus: false,
    });

/** The signed-in user's autosaved copy of a published or scheduled entry, or null. */
export const autosaveQuery = (id: number) =>
    queryOptions({
        queryKey: entryKeys.autosave(id),
        queryFn: async (): Promise<EntryAutosaveData | null> =>
            (await http.get<ApiItem<EntryAutosaveData | null>>(`${entries}/${id}/autosave`)).data
                .data,
        staleTime: Infinity,
        refetchOnWindowFocus: false,
    });

/** Categories, tags and their terms, for the sidebar pickers. */
export const taxonomiesQuery = queryOptions({
    queryKey: ['taxonomies'],
    queryFn: async (): Promise<TaxonomyData[]> =>
        (await http.get<ApiItem<TaxonomyData[]>>(`${API_BASE}/taxonomies`)).data.data,
    staleTime: 5 * 60_000,
});

/** Without a `locale` the entry is in the site's main language. */
export async function createEntry(
    type: EntryType,
    input: EntryInput,
    locale?: Locale,
): Promise<EntryData> {
    // A new entry has no updated_at to check.
    const body: EntryInput = { ...input };
    delete body.updated_at;
    return (await http.post<ApiItem<EntryData>>(entries, { type, locale, ...body })).data.data;
}

export async function updateEntry(id: number, input: EntryInput): Promise<EntryData> {
    return (await http.patch<ApiItem<EntryData>>(`${entries}/${id}`, input)).data.data;
}

export async function autosaveEntry(id: number, input: EntryInput): Promise<AutosaveResultData> {
    return (await http.put<ApiItem<AutosaveResultData>>(`${entries}/${id}/autosave`, input)).data
        .data;
}

export async function discardAutosave(id: number): Promise<void> {
    await http.delete(`${entries}/${id}/autosave`);
}

/** Starts a translation: a draft copy in another language, linked to the entry (ADR 0020). */
export async function createTranslation(id: number, locale: Locale): Promise<EntryData> {
    return (await http.post<ApiItem<EntryData>>(`${entries}/${id}/translations`, { locale })).data
        .data;
}

/** How the entry's translations stand against the main language (ADR 0021). */
export const translationsQuery = (id: number) =>
    queryOptions({
        queryKey: entryKeys.translations(id),
        queryFn: async (): Promise<TranslationOverviewData> =>
            (await http.get<ApiItem<TranslationOverviewData>>(`${entries}/${id}/translations`)).data
                .data,
    });

/** Queues the automatic translation from the main language into these languages. */
export async function translateAutomatically(
    id: number,
    locales: Locale[],
): Promise<TranslationOverviewData> {
    return (
        await http.post<ApiItem<TranslationOverviewData>>(
            `${entries}/${id}/translations/automatic`,
            { locales },
        )
    ).data.data;
}

/** Says that this translation matches the main language as it is now. */
export async function markTranslationCurrent(id: number): Promise<TranslationOverviewData> {
    return (
        await http.post<ApiItem<TranslationOverviewData>>(`${entries}/${id}/translations/current`)
    ).data.data;
}

export type EntryAction = 'publish' | 'unpublish' | 'submit' | 'restore';

export async function runEntryAction(id: number, action: EntryAction): Promise<EntryData> {
    return (await http.post<ApiItem<EntryData>>(`${entries}/${id}/${action}`)).data.data;
}

/** `publishedAt` is an ISO 8601 UTC time in the future. */
export async function scheduleEntry(id: number, publishedAt: string): Promise<EntryData> {
    return (
        await http.post<ApiItem<EntryData>>(`${entries}/${id}/schedule`, {
            published_at: publishedAt,
        })
    ).data.data;
}

export async function trashEntry(id: number): Promise<EntryData> {
    return (await http.delete<ApiItem<EntryData>>(`${entries}/${id}`)).data.data;
}

export async function createPreviewLink(id: number): Promise<EntryPreviewLinkData> {
    return (await http.post<ApiItem<EntryPreviewLinkData>>(`${entries}/${id}/preview`)).data.data;
}

/** A 409 `edit_conflict`: someone else saved the entry after it was loaded. */
export function isEditConflict(error: unknown): boolean {
    return isAxiosError<ApiError>(error) && error.response?.status === 409;
}

export type BulkEntryAction = 'publish' | 'unpublish' | 'submit' | 'trash' | 'restore';

export type BulkEntryResult = {
    succeeded: number[];
    failed: { id: number; code: string; message: string }[];
};

/** Up to 100 entries at once; each one is checked against the user's permissions (docs/04). */
export async function bulkEntries(
    action: BulkEntryAction,
    ids: number[],
): Promise<BulkEntryResult> {
    return (await http.post<{ data: BulkEntryResult }>(`${entries}/bulk`, { action, ids })).data
        .data;
}

/** An entry's saved versions, newest first (task 3.1). */
export const revisionsQuery = (id: number) =>
    queryOptions({
        queryKey: entryKeys.revisions(id),
        queryFn: async (): Promise<RevisionData[]> =>
            (await http.get<ApiItem<RevisionData[]>>(`${entries}/${id}/revisions`)).data.data,
        // A save since the dialog was last open added one.
        staleTime: 0,
        refetchOnMount: 'always',
    });

/** One revision with everything it holds, for the compare. A revision never changes. */
export const revisionQuery = (entryId: number, revisionId: number) =>
    queryOptions({
        queryKey: entryKeys.revision(entryId, revisionId),
        queryFn: async (): Promise<RevisionDetailData> =>
            (
                await http.get<ApiItem<RevisionDetailData>>(
                    `${entries}/${entryId}/revisions/${revisionId}`,
                )
            ).data.data,
        staleTime: Infinity,
    });

/** Puts a revision's content back; returns the saved entry. A 409 means someone saved since `updatedAt`. */
export async function restoreRevision(
    entryId: number,
    revisionId: number,
    updatedAt: string | null,
): Promise<EntryData> {
    return (
        await http.post<ApiItem<EntryData>>(
            `${entries}/${entryId}/revisions/${revisionId}/restore`,
            { updated_at: updatedAt },
        )
    ).data.data;
}
