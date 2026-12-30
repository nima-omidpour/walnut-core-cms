import { createContext, useContext, useMemo, type ReactNode } from 'react';
import type { BlockTypeData, LibraryItemData } from '../../types/generated';
import type { BlockRegistry } from './registry';
import type { BlockNode } from './types';

/** An item chosen in the media library. */
export type MediaItem = { id: number; url: string; alt: string };

/**
 * How blocks reach the media library. The MediaPicker dialog provides it; without one (no
 * `media.view` permission) image blocks say the library is not available.
 */
export type MediaSource = {
    /** `anyFile`: show every kind of file at first, not only pictures. */
    pick: (options: { multiple: boolean; anyFile?: boolean }) => Promise<MediaItem[]>;
    /** A small preview URL for an item already in a block, when known. */
    thumbnail?: (id: number) => string | null;
    /** The file's name, when known; for files without a preview, such as a PDF. */
    fileName?: (id: number) => string | null;
};

/**
 * The content library inside an entry editor (task 3.3): the reusable blocks to pick from, and
 * how to save a group of blocks as a new one. Without it (a library item being edited, tests)
 * the editor offers no reusable blocks.
 */
export type BlockLibrary = {
    reusableBlocks: readonly LibraryItemData[];
    /** Saves blocks as a new reusable block and resolves with it. */
    saveReusable?: (name: string, blocks: BlockNode[]) => Promise<LibraryItemData>;
};

type BlockEditorContextValue = {
    library: BlockLibrary | null;
    definitions: ReadonlyMap<string, BlockTypeData>;
    registry: BlockRegistry;
    media: MediaSource | null;
    /** The signed-in user's permissions (from /me); null when not known. */
    permissions: ReadonlySet<string> | null;
};

const BlockEditorContext = createContext<BlockEditorContextValue | null>(null);

/**
 * Block types, editors and media for the editors inside. The registry is passed in (not
 * imported here) because the core editors themselves render block lists.
 */
export function BlockEditorProvider({
    definitions,
    registry,
    media = null,
    permissions = null,
    library = null,
    children,
}: {
    definitions: ReadonlyMap<string, BlockTypeData>;
    registry: BlockRegistry;
    media?: MediaSource | null;
    permissions?: ReadonlySet<string> | null;
    library?: BlockLibrary | null;
    children: ReactNode;
}) {
    const value = useMemo(
        () => ({ definitions, registry, media, permissions, library }),
        [definitions, registry, media, permissions, library],
    );

    return <BlockEditorContext.Provider value={value}>{children}</BlockEditorContext.Provider>;
}

/** The block types, editors and media source of the surrounding block editor. */
export function useBlockEditor(): BlockEditorContextValue {
    const value = useContext(BlockEditorContext);
    if (value === null) {
        throw new Error('useBlockEditor() must be used inside a BlockEditorProvider.');
    }

    return value;
}

/**
 * Whether the user may add or change blocks of this type: a type with a `permission` (raw HTML
 * needs `content.html`) needs it. Unknown permissions allow it; the server checks again.
 */
export function useCanEdit(): (definition: BlockTypeData) => boolean {
    const permissions = useContext(BlockEditorContext)?.permissions ?? null;

    return (definition) =>
        definition.permission === null ||
        permissions === null ||
        permissions.has(definition.permission);
}

/** The media source, or null when there is no block editor around (or no library yet). */
export function useMediaSource(): MediaSource | null {
    return useContext(BlockEditorContext)?.media ?? null;
}
