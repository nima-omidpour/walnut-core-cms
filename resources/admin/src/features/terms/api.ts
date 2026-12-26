import { queryOptions } from '@tanstack/react-query';
import { API_BASE, http } from '../../lib/http';
import type { ApiItem } from '../../types/api';
import type { Locale, TaxonomyData, TermData } from '../../types/generated';
import type { TermOrderItem } from './tree';

// The list itself is the editor's taxonomiesQuery (features/entries/api), so a change here
// shows up in the editor's pickers too.
export { taxonomiesQuery } from '../entries/api';

export const TAXONOMIES_KEY = ['taxonomies'] as const;

/** Robots values a term may set; empty means the site default (index, follow). */
export const ROBOTS = ['noindex,follow', 'index,nofollow', 'noindex,nofollow'] as const;

export type SeoInput = {
    title: string | null;
    description: string | null;
    canonical: string | null;
    robots: string | null;
};

export type TermInput = {
    name: string;
    slug: string | null;
    description: string | null;
    /** Left out for a flat taxonomy such as tags. */
    parent_id?: number | null;
    seo: SeoInput;
    /** Texts in the additional languages; an empty name removes the translation. */
    translations?: TermTranslationInput[];
};

export type TermTranslationInput = {
    locale: Locale;
    name: string | null;
    slug: string | null;
    description: string | null;
};

export type TaxonomyInput = { key: string; name: string; hierarchical: boolean };

const taxonomies = `${API_BASE}/taxonomies`;
const terms = `${API_BASE}/terms`;

/** One term with its description and SEO fields, for the edit form. */
export const termQuery = (id: number) =>
    queryOptions({
        queryKey: ['terms', id],
        queryFn: async (): Promise<TermData> =>
            (await http.get<ApiItem<TermData>>(`${terms}/${id}`)).data.data,
    });

export async function createTaxonomy(input: TaxonomyInput): Promise<TaxonomyData> {
    return (await http.post<ApiItem<TaxonomyData>>(taxonomies, input)).data.data;
}

export async function renameTaxonomy(id: number, name: string): Promise<TaxonomyData> {
    return (await http.patch<ApiItem<TaxonomyData>>(`${taxonomies}/${id}`, { name })).data.data;
}

export async function deleteTaxonomy(id: number): Promise<void> {
    await http.delete(`${taxonomies}/${id}`);
}

export async function createTerm(taxonomyId: number, input: TermInput): Promise<TermData> {
    return (await http.post<ApiItem<TermData>>(`${taxonomies}/${taxonomyId}/terms`, input)).data
        .data;
}

export async function updateTerm(id: number, input: TermInput): Promise<TermData> {
    return (await http.patch<ApiItem<TermData>>(`${terms}/${id}`, input)).data.data;
}

export async function deleteTerm(id: number): Promise<void> {
    await http.delete(`${terms}/${id}`);
}

/** Saves the whole tree of one taxonomy: every term with its parent and position. */
export async function reorderTerms(taxonomyId: number, order: TermOrderItem[]): Promise<void> {
    await http.put(`${taxonomies}/${taxonomyId}/terms/order`, { terms: order });
}
