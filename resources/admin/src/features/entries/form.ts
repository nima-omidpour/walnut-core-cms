import { z } from 'zod';
import { isHttpUrl } from '../../lib/safe-url';
import type { EntryAutosaveData, EntryData, SeoMetaData } from '../../types/generated';
import type { BlockNode } from '../blocks/types';
import type { EntryInput } from './api';

/** The robots select's "site default" value; the API stores it as null. */
export const DEFAULT_ROBOTS = 'default';

/** The robots values an editor may choose (App\Core\Seo\Models\SeoMeta::ROBOTS). */
export const ROBOTS = ['noindex,follow', 'index,nofollow', 'noindex,nofollow'] as const;

/**
 * The editor form. `published_at` is an ISO 8601 UTC time (the sidebar shows it as a Jalali date
 * and time in Tehran); it is sent only when scheduling. Blocks are checked by the block editor
 * and the server, so the schema only requires a list. `seo` holds the search engine overrides
 * (task 1.16); empty text means "use the default".
 */
export const entryFormSchema = z.object({
    title: z.string().trim().min(1).max(255),
    slug: z.string().max(190),
    excerpt: z.string().max(1000),
    content: z.array(z.custom<BlockNode>((value) => typeof value === 'object' && value !== null)),
    terms: z.array(z.number().int()),
    featured_image: z.number().int().positive().nullable(),
    published_at: z.string().nullable(),
    seo: z.object({
        title: z.string().max(190),
        description: z.string().max(500),
        canonical: z
            .string()
            .max(2048)
            .refine(
                (value) => value.trim() === '' || isHttpUrl(value.trim()),
                'نشانی باید با http یا https آغاز شود.',
            ),
        robots: z.string(),
        og_image_id: z.number().int().positive().nullable(),
    }),
});

export type EntryFormValues = z.input<typeof entryFormSchema>;

type SeoFormValues = EntryFormValues['seo'];

const emptySeo: SeoFormValues = {
    title: '',
    description: '',
    canonical: '',
    robots: DEFAULT_ROBOTS,
    og_image_id: null,
};

export const emptyEntryForm: EntryFormValues = {
    title: '',
    slug: '',
    excerpt: '',
    content: [],
    terms: [],
    featured_image: null,
    published_at: null,
    seo: emptySeo,
};

function featuredImage(fields: Record<string, unknown> | null): number | null {
    const value = fields?.featured_image;
    return typeof value === 'number' && Number.isInteger(value) && value > 0 ? value : null;
}

function seoValues(seo: SeoMetaData | null | undefined): SeoFormValues {
    if (seo === null || seo === undefined) {
        return emptySeo;
    }
    return {
        title: seo.title ?? '',
        description: seo.description ?? '',
        canonical: seo.canonical ?? '',
        robots: seo.robots ?? DEFAULT_ROBOTS,
        og_image_id: seo.og_image_id,
    };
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
        seo: seoValues(entry.seo),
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
        seo: seoValues(copy.seo),
    };
}

/**
 * The save body. Other custom fields of the entry are kept; an empty slug asks the server for
 * one made from the title; empty SEO fields are sent as null ("use the default").
 */
export function toEntryInput(values: EntryFormValues, entry: EntryData | null): EntryInput {
    const excerpt = values.excerpt.trim();
    const orNull = (value: string) => (value.trim() === '' ? null : value.trim());
    return {
        title: values.title.trim(),
        slug: values.slug.trim() === '' ? null : values.slug.trim(),
        excerpt: excerpt === '' ? null : excerpt,
        content: values.content,
        fields: { ...(entry?.fields ?? {}), featured_image: values.featured_image },
        terms: values.terms,
        seo: {
            title: orNull(values.seo.title),
            description: orNull(values.seo.description),
            canonical: orNull(values.seo.canonical),
            robots: values.seo.robots === DEFAULT_ROBOTS ? null : values.seo.robots,
            og_image_id: values.seo.og_image_id,
        },
        updated_at: entry?.updated_at ?? null,
    };
}
