import { Box, CircleAlert } from 'lucide-react';
import { useCallback, useMemo } from 'react';
import { useTranslation } from 'react-i18next';
import type { BlockTypeData } from '../../types/generated';
import { blockRegistry } from './default-registry';
import { GenericBlockEdit } from './GenericBlockEdit';
import type { BlockRegistry } from './registry';
import { attrsErrors } from './schema';
import type { BlockAttrs, BlockNode } from './types';

export type BlockEditHostProps = {
    block: BlockNode;
    /** The server's block types by name (GET /blocks). */
    definitions: ReadonlyMap<string, BlockTypeData>;
    /**
     * Receives an update function, so quick successive edits never work on a stale block:
     * `onChange(update => setBlocks(blocks => blocks.map(b => b.id === id ? update(b) : b)))`.
     */
    onChange: (update: (block: BlockNode) => BlockNode) => void;
    registry?: BlockRegistry;
};

/**
 * Edits one block with the editor registered for its type, the generic form when there is
 * none, or a notice when the server does not know the type (ADR 0007).
 */
export function BlockEdit({
    block,
    definitions,
    onChange,
    registry = blockRegistry,
}: BlockEditHostProps) {
    const { t } = useTranslation();
    const definition = definitions.get(block.type);
    const editor = registry.get(block.type);

    const errors = useMemo(
        () => (definition === undefined ? {} : attrsErrors(definition, block.attrs)),
        [definition, block.attrs],
    );
    const handleChange = useCallback(
        (patch: Partial<BlockAttrs>) =>
            onChange((current) => ({ ...current, attrs: { ...current.attrs, ...patch } })),
        [onChange],
    );

    if (definition === undefined) {
        return (
            <section
                aria-label={t('blocks.unavailable')}
                data-block-type={block.type}
                className="flex gap-3 rounded-md border border-dashed border-input bg-muted p-4 text-sm"
            >
                <CircleAlert className="size-5 shrink-0 text-muted-foreground" aria-hidden />
                <div>
                    <p className="font-medium">{t('blocks.unavailable')}</p>
                    <p className="text-muted-foreground">{t('blocks.unavailableHint')}</p>
                </div>
            </section>
        );
    }

    const Edit = editor?.Edit ?? GenericBlockEdit;
    const Icon = editor?.icon ?? Box;
    const label = editor?.labelKey === undefined ? definition.label : t(editor.labelKey);

    return (
        <section
            aria-label={label}
            data-block-type={block.type}
            className="space-y-3 rounded-md border border-input p-4"
        >
            <p className="flex items-center gap-2 text-sm text-muted-foreground">
                <Icon className="size-4" aria-hidden />
                {label}
            </p>
            <Edit block={block} definition={definition} onChange={handleChange} errors={errors} />
        </section>
    );
}
