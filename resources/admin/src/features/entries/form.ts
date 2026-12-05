import { z } from 'zod';
import type { EntryAutosaveData, EntryData } from '../../types/generated';
import type { BlockNode } from '../blocks/types';
import type { EntryInput } from './api';

/**
 * The editor form. `published_at` is an ISO 8601 UTC time (the sidebar shows it as a Jalali date
 * and time in Tehran); it is sent only when scheduling. Blocks are checked by the block editor
 * and the server, so the schema only requires a list.
 */
export const entryFormSchema = z.object({
    title: z.string().trim().min(1).max(255),
    slug: z.string().max(190),
    excerpt: z.string().max(1000),
    content: z.array(z.custom<BlockNode>((value) => typeof value === 'object' && value !== null)),
    terms: z.array(z.number().int()),
    featured_image: z.number().int().positive().nullable(),
    published_at: z.string().nullable(),
});

export type EntryFormValues = z.input<typeof entryFormSchema>;

export const emptyEntryForm: EntryFormValues = {
    title: '',
    slug: '',
    excerpt: '',
    content: [],
    terms: [],
    featured_image: null,
    published_at: null,
};

function featuredImage(fields: Record<string, unknown> | null): number | null {
    const value = fields?.featured_image;
    return typeof value === 'number' && Number.isInteger(value) && value > 0 ? value : null;
}

export function formValuesFromEntry(entry: EntryData): EntryFormValues {
    return {
        title: entry.title,
        slug: entry.slug,
        excerpt: entry.excerpt ?? '',
        content: entry.content as BlockNode[],
        terms: entry.terms.map((term) => term.id),
        featured_image: featuredImage(entry.fields),
        published_at: entry.published_at,
    };
}

/** The entry with the user's autosaved copy on top (restoring a copy). */
export function formValuesFromAutosave(copy: EntryAutosaveData, entry: EntryData): EntryFormValues {
    return {
        ...formValuesFromEntry(entry),
        title: copy.title,
        slug: copy.slug ?? entry.slug,
        excerpt: copy.excerpt ?? '',
        content: copy.content as BlockNode[],
        terms: copy.terms,
        featured_image: featuredImage(copy.fields),
    };
}

/**
 * The save body. Other custom fields of the entry are kept; an empty slug asks the server for
 * one made from the title.
 */
export function toEntryInput(values: EntryFormValues, entry: EntryData | null): EntryInput {
    const excerpt = values.excerpt.trim();
    return {
        title: values.title.trim(),
        slug: values.slug.trim() === '' ? null : values.slug.trim(),
        excerpt: excerpt === '' ? null : excerpt,
        content: values.content,
        fields: { ...(entry?.fields ?? {}), featured_image: values.featured_image },
        terms: values.terms,
        updated_at: entry?.updated_at ?? null,
    };
}
