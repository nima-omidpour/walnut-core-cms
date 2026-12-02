import { Box, CircleAlert } from 'lucide-react';
import { useCallback, useMemo, type HTMLAttributes, type ReactNode, type Ref } from 'react';
import { useTranslation } from 'react-i18next';
import { cn } from '../../lib/utils';
import type { BlockTypeData } from '../../types/generated';
import { GenericBlockEdit } from './GenericBlockEdit';
import type { BlockEditor, BlockRegistry } from './registry';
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
    /** The block editors (default-registry's `blockRegistry` in the admin). */
    registry: BlockRegistry;
    /** Block actions shown in the block's header (the block list's toolbar). */
    toolbar?: ReactNode;
    /** Extra attributes and handlers for the block's outer element (keyboard shortcuts). */
    frameProps?: HTMLAttributes<HTMLElement>;
    frameRef?: Ref<HTMLElement>;
    onEnter?: () => void;
    onDeleteEmpty?: () => void;
};

/** The block's name for people: the editor's translated label, else the server's. */
export function useBlockLabel(): (
    type: string,
    definition?: BlockTypeData,
    editor?: BlockEditor,
) => string {
    const { t } = useTranslation();

    return useCallback(
        (type, definition, editor) =>
            editor?.labelKey !== undefined ? t(editor.labelKey) : (definition?.label ?? type),
        [t],
    );
}

const FRAME =
    'group/block relative rounded-md border border-transparent p-3 focus-within:border-input hover:border-input';

/**
 * Edits one block with the editor registered for its type, the generic form when there is
 * none, or a notice when the server does not know the type (ADR 0007).
 */
export function BlockEdit({
    block,
    definitions,
    onChange,
    registry,
    toolbar,
    frameProps,
    frameRef,
    onEnter,
    onDeleteEmpty,
}: BlockEditHostProps) {
    const { t } = useTranslation();
    const labelOf = useBlockLabel();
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
    const handleChildren = useCallback(
        (update: (children: BlockNode[]) => BlockNode[]) =>
            onChange((current) => ({ ...current, children: update(current.children ?? []) })),
        [onChange],
    );

    if (definition === undefined) {
        return (
            <section
                ref={frameRef}
                aria-label={t('blocks.unavailable')}
                data-block-type={block.type}
                data-block-id={block.id}
                {...frameProps}
                className={cn(FRAME, frameProps?.className)}
            >
                {toolbar !== undefined && <div className="mb-2 flex justify-end">{toolbar}</div>}
                <div className="flex gap-3 rounded-md border border-dashed border-input bg-muted p-4 text-sm">
                    <CircleAlert className="size-5 shrink-0 text-muted-foreground" aria-hidden />
                    <div>
                        <p className="font-medium">{t('blocks.unavailable')}</p>
                        <p className="text-muted-foreground">{t('blocks.unavailableHint')}</p>
                    </div>
                </div>
            </section>
        );
    }

    const Edit = editor?.Edit ?? GenericBlockEdit;
    const Icon = editor?.icon ?? Box;
    const label = labelOf(block.type, definition, editor);

    return (
        <section
            ref={frameRef}
            aria-label={label}
            data-block-type={block.type}
            data-block-id={block.id}
            {...frameProps}
            className={cn(FRAME, frameProps?.className)}
        >
            <div className="mb-2 flex min-h-9 items-center gap-2">
                <p className="flex flex-1 items-center gap-2 text-xs text-muted-foreground">
                    <Icon className="size-4" aria-hidden />
                    {label}
                </p>
                {toolbar}
            </div>
            <div data-block-body>
                <Edit
                    block={block}
                    definition={definition}
                    onChange={handleChange}
                    onChildrenChange={handleChildren}
                    errors={errors}
                    onEnter={onEnter}
                    onDeleteEmpty={onDeleteEmpty}
                />
            </div>
        </section>
    );
}
