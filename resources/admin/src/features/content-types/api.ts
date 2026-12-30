import { queryOptions, useQuery } from '@tanstack/react-query';
import {
    BookOpen,
    Briefcase,
    Calendar,
    FileText,
    Folder,
    GraduationCap,
    Image,
    Layers,
    MapPin,
    Megaphone,
    MessageSquare,
    Newspaper,
    Package,
    Star,
    Users,
    Video,
    type LucideIcon,
} from 'lucide-react';
import { API_BASE, http } from '../../lib/http';
import type { ApiItem } from '../../types/api';
import type { ContentTypeData } from '../../types/generated';

/** A content type's name: `page`, `post`, or one a module registered (task 3.2, ADR 0012). */
export type EntryType = string;

/** The names a content type may have; the editor's `?type=` is checked against it. */
export const TYPE_NAME = /^[a-z][a-z0-9_]{0,49}$/;

// The stand-ins below cannot know which taxonomies a module took for itself, so they allow all.
const ANY_TAXONOMY = '*';

/** Whether entries of the type may use terms of the taxonomy (the server checks it too). */
export function allowsTaxonomy(type: ContentTypeData, key: string): boolean {
    return type.taxonomies.includes(key) || type.taxonomies.includes(ANY_TAXONOMY);
}

/**
 * The two built-in types as the server describes them. They stand in until the registered
 * types have loaded (and in tests, which render screens without the query).
 */
export const BUILT_IN_TYPES: Record<'page' | 'post', ContentTypeData> = {
    page: {
        name: 'page',
        label: 'Pages',
        singular_label: 'Page',
        built_in: true,
        prefix: null,
        hierarchical: true,
        archive: false,
        dated: false,
        excerpt: true,
        featured_image: true,
        icon: 'FileText',
        fields: [],
        taxonomies: [ANY_TAXONOMY],
        templates: [],
        groups: [],
        quick_create: false,
    },
    post: {
        name: 'post',
        label: 'Posts',
        singular_label: 'Post',
        built_in: true,
        prefix: 'blog',
        hierarchical: false,
        archive: true,
        dated: true,
        excerpt: true,
        featured_image: true,
        icon: 'Newspaper',
        fields: [],
        taxonomies: [ANY_TAXONOMY],
        templates: [],
        groups: [],
        quick_create: false,
    },
};

// The URL prefix of every known type, for publicPath(). Filled when the types load.
const prefixes = new Map<string, string | null>([
    ['page', null],
    ['post', 'blog'],
]);

// The singular label of every type a module registered, for typeLabel().
const labels = new Map<string, string>();

/** The URL prefix of a type: null for pages, `blog` for posts, a module's own for the rest. */
export function typePrefix(type: EntryType): string | null {
    return prefixes.get(type) ?? null;
}

/**
 * The singular label of a module's type, for places that name an entry's type with a translation
 * key per built-in type: pass it as the key's `defaultValue`. Falls back to the type's name.
 */
export function typeLabel(type: EntryType): string {
    return labels.get(type) ?? type;
}

/** Every registered content type, built-in first. They change only when a module is switched. */
export const contentTypesQuery = queryOptions({
    queryKey: ['content-types'],
    queryFn: async (): Promise<ContentTypeData[]> => {
        const types = (await http.get<ApiItem<ContentTypeData[]>>(`${API_BASE}/content-types`)).data
            .data;
        for (const type of types) {
            prefixes.set(type.name, type.prefix);
            labels.set(type.name, type.singular_label);
        }
        return types;
    },
    staleTime: Infinity,
});

/** The registered types; the built-in two until they have loaded (or without content.view). */
export function useContentTypes(enabled = true): ContentTypeData[] {
    const { data } = useQuery({ ...contentTypesQuery, enabled });
    return data ?? [BUILT_IN_TYPES.page, BUILT_IN_TYPES.post];
}

/** Types a module registered, in registration order. */
export function useCustomContentTypes(enabled = true): ContentTypeData[] {
    return useContentTypes(enabled).filter((type) => !type.built_in);
}

/** One type by name: the registered definition, a built-in stand-in, or undefined. */
export function useContentType(name: EntryType): ContentTypeData | undefined {
    const types = useContentTypes();
    return types.find((type) => type.name === name) ?? builtInType(name);
}

export function builtInType(name: EntryType): ContentTypeData | undefined {
    return name === 'page' || name === 'post' ? BUILT_IN_TYPES[name] : undefined;
}

/**
 * The type an editor works with: the registered one, else a built-in stand-in, else (an entry
 * of a module that was switched off) a bare type with no fields of its own.
 */
export function editorType(types: ContentTypeData[], name: EntryType): ContentTypeData {
    return (
        types.find((type) => type.name === name) ??
        builtInType(name) ?? {
            ...BUILT_IN_TYPES.post,
            name,
            label: name,
            singular_label: name,
            built_in: false,
            prefix: typePrefix(name),
            dated: false,
            taxonomies: [],
        }
    );
}

// Modules name an icon from this list; anything else gets the generic one. A fixed list keeps
// the whole icon set out of the bundle.
const ICONS: Record<string, LucideIcon> = {
    BookOpen,
    Briefcase,
    Calendar,
    FileText,
    Folder,
    GraduationCap,
    Image,
    Layers,
    MapPin,
    Megaphone,
    MessageSquare,
    Newspaper,
    Package,
    Star,
    Users,
    Video,
};

export function typeIcon(name: string): LucideIcon {
    return ICONS[name] ?? FileText;
}
