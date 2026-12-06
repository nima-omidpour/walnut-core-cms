import { useTranslation } from 'react-i18next';
import type { BlockTypeData } from '../../types/generated';
import { BlockList } from './BlockList';
import { BlockEditorProvider, type BlockLibrary, type MediaSource } from './context';
import { blockRegistry } from './default-registry';
import type { BlockRegistry } from './registry';
import type { BlockNode } from './types';

/**
 * The block editor for an entry's content (ADR 0007): the page's blocks, with the block types
 * from GET /blocks. `onChange` receives update functions, so wire it to a state setter:
 * `<BlockDocumentEditor value={blocks} onChange={setBlocks} ... />`.
 */
export function BlockDocumentEditor({
    value,
    onChange,
    definitions,
    registry,
    media = null,
    permissions = null,
    library = null,
}: {
    value: BlockNode[];
    onChange: (update: (blocks: BlockNode[]) => BlockNode[]) => void;
    definitions: ReadonlyMap<string, BlockTypeData>;
    registry?: BlockRegistry;
    media?: MediaSource | null;
    /** The signed-in user's permissions: blocks needing others are not offered or editable. */
    permissions?: ReadonlySet<string> | null;
    /** Reusable blocks to insert and save (task 3.3); none inside the library itself. */
    library?: BlockLibrary | null;
}) {
    const { t } = useTranslation();

    return (
        <BlockEditorProvider
            definitions={definitions}
            registry={registry ?? blockRegistry}
            media={media}
            permissions={permissions}
            library={library}
        >
            <BlockList
                blocks={value}
                onChange={onChange}
                parent={null}
                label={t('blocks.document')}
            />
        </BlockEditorProvider>
    );
}
