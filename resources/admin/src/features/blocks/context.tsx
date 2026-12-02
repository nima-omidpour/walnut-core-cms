import { createContext, useContext, useMemo, type ReactNode } from 'react';
import type { BlockTypeData } from '../../types/generated';
import type { BlockRegistry } from './registry';

/** An item chosen in the media library. */
export type MediaItem = { id: number; url: string; alt: string };

/**
 * How blocks reach the media library. The MediaPicker dialog (task 1.12) provides it; until
 * then image blocks say the library is not available.
 */
export type MediaSource = {
    pick: (options: { multiple: boolean }) => Promise<MediaItem[]>;
    /** A small preview URL for an item already in a block, when known. */
    thumbnail?: (id: number) => string | null;
};

type BlockEditorContextValue = {
    definitions: ReadonlyMap<string, BlockTypeData>;
    registry: BlockRegistry;
    media: MediaSource | null;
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
    children,
}: {
    definitions: ReadonlyMap<string, BlockTypeData>;
    registry: BlockRegistry;
    media?: MediaSource | null;
    children: ReactNode;
}) {
    const value = useMemo(() => ({ definitions, registry, media }), [definitions, registry, media]);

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

/** The media source, or null when there is no block editor around (or no library yet). */
export function useMediaSource(): MediaSource | null {
    return useContext(BlockEditorContext)?.media ?? null;
}
