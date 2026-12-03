import type { Editor } from '@tiptap/core';
import { render, screen } from '@testing-library/react';
import { useState } from 'react';
import { DirectionProvider } from '../../components/direction-provider';
import { Toaster } from 'sonner';
import i18n from '../../i18n';
import type { BlockTypeData } from '../../types/generated';
import { definitionsByName } from './api';
import { BlockDocumentEditor } from './BlockDocumentEditor';
import type { MediaSource } from './context';
import coreBlockTypes from './fixtures/core-block-types.json';
import { loadBlocks } from './schema';
import type { BlockNode } from './types';

/** The core block types exactly as GET /blocks returns them (kept in step by a PHP test). */
export const definitions = definitionsByName(coreBlockTypes as BlockTypeData[]);

export const t = (key: string, options: Record<string, unknown> = {}): string =>
    i18n.t(key, options);

/**
 * Renders the block editor holding `initial` (stored JSON), in Persian unless told otherwise.
 * The editor's current JSON is kept in an <output>; read it with savedBlocks().
 */
export function renderEditor(
    initial: unknown[],
    {
        media = null,
        lang = 'fa',
        permissions = null,
    }: {
        media?: MediaSource | null;
        lang?: 'fa' | 'en';
        permissions?: ReadonlySet<string> | null;
    } = {},
) {
    function Harness() {
        const [blocks, setBlocks] = useState<BlockNode[]>(() => loadBlocks(initial));

        return (
            <DirectionProvider lang={lang}>
                <BlockDocumentEditor
                    value={blocks}
                    onChange={setBlocks}
                    definitions={definitions}
                    media={media}
                    permissions={permissions}
                />
                <output data-testid="json">{JSON.stringify(blocks)}</output>
                <Toaster />
            </DirectionProvider>
        );
    }

    return render(<Harness />);
}

/** The JSON the editor would save now. */
export function savedBlocks(): BlockNode[] {
    return JSON.parse(screen.getByTestId('json').textContent ?? '[]') as BlockNode[];
}

/** The Tiptap editor behind a rich text field (Tiptap puts it on its element). */
export function tiptapOf(element: HTMLElement): Editor {
    return (element as HTMLElement & { editor: Editor }).editor;
}

/** A stored block, as the API returns it. */
export function stored(
    type: string,
    attrs: Record<string, unknown>,
    id = `${type}-0001`,
    children?: BlockNode[],
): BlockNode {
    const definition = definitions.get(type)!;
    const defaults = Object.fromEntries(
        definition.fields.map((field) => [field.name, field.default]),
    );
    return {
        id,
        type,
        v: definition.version,
        attrs: { ...defaults, ...attrs },
        ...(children === undefined ? {} : { children }),
    };
}

export const text = (value: string) => (value === '' ? [] : [{ type: 'text', text: value }]);

/** A fake media library that returns these items, one call after another. */
export function fakeMedia(...answers: { id: number; url: string; alt: string }[][]): MediaSource {
    const queue = [...answers];

    return { pick: async () => queue.shift() ?? [], thumbnail: () => null };
}
