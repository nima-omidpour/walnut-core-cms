import {
    DndContext,
    KeyboardSensor,
    PointerSensor,
    closestCenter,
    useSensor,
    useSensors,
    type Announcements,
    type DragEndEvent,
} from '@dnd-kit/core';
import {
    SortableContext,
    sortableKeyboardCoordinates,
    useSortable,
    verticalListSortingStrategy,
} from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';
import { ChevronDown, ChevronUp, Copy, GripVertical, Link2, Plus, Trash2 } from 'lucide-react';
import { useEffect, useMemo, useRef, useState, type KeyboardEvent } from 'react';
import { useTranslation } from 'react-i18next';
import { toast } from '../../components/ui/toaster';
import { Button } from '../../components/ui/button';
import { displayDigits } from '../../lib/digits';
import type { BlockTypeData } from '../../types/generated';
import { BlockEdit, useBlockLabel } from './BlockEdit';
import { BlockInserter } from './BlockInserter';
import { SaveReusableDialog } from './SaveReusableDialog';
import { useBlockEditor } from './context';
import {
    cloneWithNewIds,
    insertBlock,
    moveBlock,
    moveIndex,
    removeBlock,
    replaceBlock,
    updateBlock,
} from './operations';
import { plainText } from './rich-text';
import { createBlockWith, fits } from './schema';
import { Toolbar, ToolbarButton, ToolbarSeparator } from './Toolbar';
import type { BlockAttrs, BlockNode, RichText } from './types';

/** Where focus goes after a change: a new block's first field, a block, or the end of a block's text. */
type FocusRequest = { id: string; mode: 'new' | 'frame' | 'last-field'; seq: number };

type ListActions = {
    move: (id: string, offset: number) => void;
    duplicate: (id: string) => void;
    remove: (id: string) => void;
    insertAfter: (type: string, afterId: string | null, attrs?: BlockAttrs) => void;
    replace: (id: string, type: string, attrs?: BlockAttrs) => void;
    update: (id: string, update: (block: BlockNode) => BlockNode) => void;
    removeEmpty: (id: string) => void;
};

/** Whether the block is, or contains, a reference to a reusable block. */
function holdsReusable(block: BlockNode): boolean {
    return block.type === 'reusable' || (block.children ?? []).some(holdsReusable);
}

const FIELDS = '[contenteditable="true"], input, textarea, select';

/**
 * An editable list of blocks: the page's content, or the inside of a container such as a column.
 *
 * - Reorder by dragging the handle, with the move buttons, or with Alt+↑ / Alt+↓.
 * - Ctrl+Shift+D duplicates a block; Ctrl+Shift+Backspace removes it (with an undo toast).
 * - In a paragraph, Enter starts a new paragraph, Backspace in an empty one removes it, and
 *   "/" in an empty one opens the block picker to replace it.
 */
export function BlockList({
    blocks,
    onChange,
    parent,
    label,
}: {
    blocks: BlockNode[];
    onChange: (update: (blocks: BlockNode[]) => BlockNode[]) => void;
    /** The container's block type, or null for the top level. */
    parent: BlockTypeData | null;
    label: string;
}) {
    const { t, i18n } = useTranslation();
    const { definitions, registry } = useBlockEditor();
    const labelOf = useBlockLabel();
    const [focus, setFocus] = useState<FocusRequest | null>(null);
    const seq = useRef(0);
    const [appendOpen, setAppendOpen] = useState(false);

    const sensors = useSensors(
        useSensor(PointerSensor, { activationConstraint: { distance: 5 } }),
        useSensor(KeyboardSensor, { coordinateGetter: sortableKeyboardCoordinates }),
    );

    const request = (id: string, mode: FocusRequest['mode']) => {
        seq.current += 1;
        setFocus({ id, mode, seq: seq.current });
    };

    const paragraphFits = useMemo(() => {
        const paragraph = definitions.get('paragraph');
        return paragraph !== undefined && fits(paragraph, parent);
    }, [definitions, parent]);

    const actions: ListActions = {
        move: (id, offset) => {
            onChange((current) => moveBlock(current, id, offset));
            request(id, 'frame');
        },
        duplicate: (id) => {
            const source = blocks.find((block) => block.id === id);
            if (source === undefined) {
                return;
            }
            const copy = cloneWithNewIds(source);
            onChange((current) => insertBlock(current, copy, id));
            request(copy.id, 'frame');
        },
        remove: (id) => {
            const index = blocks.findIndex((block) => block.id === id);
            const removed = blocks[index];
            if (removed === undefined) {
                return;
            }
            const { focus: next } = removeBlock(blocks, id);
            onChange((current) => removeBlock(current, id).blocks);
            if (next !== null) {
                request(next, 'frame');
            }
            toast(
                t('blocks.removed', {
                    block: labelOf(
                        removed.type,
                        definitions.get(removed.type),
                        registry.get(removed.type),
                    ),
                }),
                {
                    action: {
                        label: t('blocks.undo'),
                        onClick: () =>
                            onChange((current) => {
                                const restored = [...current];
                                restored.splice(Math.min(index, restored.length), 0, removed);
                                return restored;
                            }),
                    },
                },
            );
        },
        insertAfter: (type, afterId, attrs) => {
            const made = createBlockWith(type, definitions, registry);
            if (made === null) {
                return;
            }
            const block =
                attrs === undefined ? made : { ...made, attrs: { ...made.attrs, ...attrs } };
            onChange((current) => insertBlock(current, block, afterId));
            request(block.id, 'new');
        },
        replace: (id, type, attrs) => {
            const made = createBlockWith(type, definitions, registry);
            if (made === null) {
                return;
            }
            const block =
                attrs === undefined ? made : { ...made, attrs: { ...made.attrs, ...attrs } };
            onChange((current) => replaceBlock(current, id, block));
            request(block.id, 'new');
        },
        update: (id, update) => onChange((current) => updateBlock(current, id, update)),
        removeEmpty: (id) => {
            const index = blocks.findIndex((block) => block.id === id);
            const previous = blocks[index - 1];
            onChange((current) => removeBlock(current, id).blocks);
            if (previous !== undefined) {
                request(previous.id, 'last-field');
            }
        },
    };

    const onDragEnd = ({ active, over }: DragEndEvent) => {
        if (over === null || active.id === over.id) {
            return;
        }
        onChange((current) => {
            const from = current.findIndex((block) => block.id === active.id);
            const to = current.findIndex((block) => block.id === over.id);
            return from === -1 || to === -1 ? current : moveIndex(current, from, to);
        });
    };

    const position = (id: string | number) =>
        displayDigits(blocks.findIndex((block) => block.id === id) + 1, i18n.language);
    const announcements: Announcements = {
        onDragStart: ({ active }) => t('blocks.drag.picked', { position: position(active.id) }),
        onDragOver: ({ over }) =>
            over === null ? undefined : t('blocks.drag.over', { position: position(over.id) }),
        onDragEnd: ({ over }) =>
            over === null ? undefined : t('blocks.drag.dropped', { position: position(over.id) }),
        onDragCancel: () => t('blocks.drag.cancelled'),
    };

    return (
        <div className="space-y-1">
            <DndContext
                sensors={sensors}
                collisionDetection={closestCenter}
                onDragEnd={onDragEnd}
                accessibility={{
                    announcements,
                    screenReaderInstructions: { draggable: t('blocks.drag.instructions') },
                }}
            >
                <SortableContext
                    items={blocks.map((block) => block.id)}
                    strategy={verticalListSortingStrategy}
                >
                    <div role="list" aria-label={label} className="space-y-1">
                        {blocks.map((block, index) => (
                            <SortableBlock
                                key={block.id}
                                block={block}
                                first={index === 0}
                                last={index === blocks.length - 1}
                                parent={parent}
                                focus={focus}
                                actions={actions}
                                paragraphFits={paragraphFits}
                            />
                        ))}
                    </div>
                </SortableContext>
            </DndContext>
            <div className="flex flex-wrap items-center gap-2 pt-1">
                <BlockInserter
                    parent={parent}
                    open={appendOpen}
                    onOpenChange={setAppendOpen}
                    onSelect={(type, attrs) => actions.insertAfter(type, null, attrs)}
                >
                    <Button variant="ghost" size="sm" className="text-muted-foreground">
                        <Plus className="size-4" aria-hidden />
                        {t('blocks.add')}
                    </Button>
                </BlockInserter>
                {blocks.length === 0 && parent === null && (
                    <span className="text-sm text-muted-foreground">{t('blocks.emptyHint')}</span>
                )}
            </div>
        </div>
    );
}

function SortableBlock({
    block,
    first,
    last,
    parent,
    focus,
    actions,
    paragraphFits,
}: {
    block: BlockNode;
    first: boolean;
    last: boolean;
    parent: BlockTypeData | null;
    focus: FocusRequest | null;
    actions: ListActions;
    paragraphFits: boolean;
}) {
    const { t } = useTranslation();
    const { definitions, registry, library } = useBlockEditor();
    const labelOf = useBlockLabel();
    const [savingReusable, setSavingReusable] = useState(false);
    const saveReusable = library?.saveReusable;
    // A reusable block never holds another one, so blocks that do are not offered.
    const canSaveReusable =
        saveReusable !== undefined && definitions.has('reusable') && !holdsReusable(block);
    const {
        attributes,
        listeners,
        setNodeRef,
        setActivatorNodeRef,
        transform,
        transition,
        isDragging,
    } = useSortable({ id: block.id });
    const frame = useRef<HTMLElement | null>(null);
    const handled = useRef(0);
    const [inserter, setInserter] = useState<null | 'after' | 'replace'>(null);

    const label = labelOf(block.type, definitions.get(block.type), registry.get(block.type));
    const isEmptyParagraph =
        block.type === 'paragraph' &&
        plainText((block.attrs.text as RichText | undefined) ?? []) === '';

    useEffect(() => {
        const element = frame.current;
        if (
            focus === null ||
            focus.id !== block.id ||
            handled.current === focus.seq ||
            element === null
        ) {
            return;
        }
        handled.current = focus.seq;
        const fields = element.querySelectorAll<HTMLElement>(`[data-block-body] :is(${FIELDS})`);
        const target =
            focus.mode === 'new'
                ? fields[0]
                : focus.mode === 'last-field'
                  ? fields[fields.length - 1]
                  : undefined;
        (target ?? element).focus();
    }, [focus, block.id]);

    const onKeyDown = (event: KeyboardEvent<HTMLElement>) => {
        const mod = event.ctrlKey || event.metaKey;
        const inText = (event.target as HTMLElement).closest('[contenteditable="true"]') !== null;

        if (event.altKey && !mod && (event.key === 'ArrowUp' || event.key === 'ArrowDown')) {
            actions.move(block.id, event.key === 'ArrowUp' ? -1 : 1);
        } else if (mod && event.shiftKey && event.code === 'KeyD') {
            actions.duplicate(block.id);
        } else if (mod && event.shiftKey && event.key === 'Backspace') {
            actions.remove(block.id);
        } else if (event.key === '/' && !mod && !event.altKey && inText && isEmptyParagraph) {
            setInserter('replace');
        } else {
            return;
        }
        // Handled here: a block around this one (a column's container) must not act on it too.
        event.preventDefault();
        event.stopPropagation();
    };

    const { tabIndex: _tabIndex, ...handleAttributes } = attributes;
    void _tabIndex;

    const toolbar = (
        // Gone while the entry cannot be edited: an empty stop for the Tab key otherwise.
        <div className="flex items-center gap-0.5 in-disabled:hidden opacity-0 transition-opacity group-focus-within/block:opacity-100 group-hover/block:opacity-100">
            <button
                ref={setActivatorNodeRef}
                type="button"
                {...handleAttributes}
                {...listeners}
                aria-label={t('blocks.actions.drag', { block: label })}
                title={t('blocks.actions.drag', { block: label })}
                className="inline-flex size-9 cursor-grab touch-none items-center justify-center rounded-md text-muted-foreground hover:bg-accent focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
            >
                <GripVertical className="size-4" aria-hidden />
            </button>
            <Toolbar aria-label={t('blocks.actions.label', { block: label })}>
                <ToolbarButton
                    label={t('blocks.actions.moveUp')}
                    shortcut="Alt+ArrowUp"
                    disabled={first}
                    onClick={() => actions.move(block.id, -1)}
                >
                    <ChevronUp className="size-4" aria-hidden />
                </ToolbarButton>
                <ToolbarButton
                    label={t('blocks.actions.moveDown')}
                    shortcut="Alt+ArrowDown"
                    disabled={last}
                    onClick={() => actions.move(block.id, 1)}
                >
                    <ChevronDown className="size-4" aria-hidden />
                </ToolbarButton>
                <ToolbarSeparator />
                <BlockInserter
                    parent={parent}
                    open={inserter !== null}
                    onOpenChange={(open) => setInserter(open ? (inserter ?? 'after') : null)}
                    onSelect={(type, attrs) =>
                        inserter === 'replace'
                            ? actions.replace(block.id, type, attrs)
                            : actions.insertAfter(type, block.id, attrs)
                    }
                >
                    <ToolbarButton label={t('blocks.actions.insertAfter')}>
                        <Plus className="size-4" aria-hidden />
                    </ToolbarButton>
                </BlockInserter>
                {canSaveReusable && (
                    <ToolbarButton
                        label={t('blocks.actions.saveReusable')}
                        onClick={() => setSavingReusable(true)}
                    >
                        <Link2 className="size-4" aria-hidden />
                    </ToolbarButton>
                )}
                <ToolbarButton
                    label={t('blocks.actions.duplicate')}
                    shortcut="Ctrl+Shift+D"
                    onClick={() => actions.duplicate(block.id)}
                >
                    <Copy className="size-4" aria-hidden />
                </ToolbarButton>
                <ToolbarButton
                    label={t('blocks.actions.remove')}
                    shortcut="Ctrl+Shift+Backspace"
                    onClick={() => actions.remove(block.id)}
                >
                    <Trash2 className="size-4" aria-hidden />
                </ToolbarButton>
            </Toolbar>
        </div>
    );

    return (
        <div
            ref={setNodeRef}
            role="listitem"
            style={{ transform: CSS.Translate.toString(transform), transition }}
            className={isDragging ? 'relative z-10 opacity-80' : undefined}
        >
            <BlockEdit
                block={block}
                definitions={definitions}
                registry={registry}
                onChange={(update) => actions.update(block.id, update)}
                toolbar={toolbar}
                frameRef={(element) => {
                    frame.current = element;
                }}
                frameProps={{
                    tabIndex: -1,
                    onKeyDown,
                    className:
                        'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
                }}
                onEnter={
                    paragraphFits ? () => actions.insertAfter('paragraph', block.id) : undefined
                }
                onDeleteEmpty={
                    block.type === 'paragraph' ? () => actions.removeEmpty(block.id) : undefined
                }
            />
            {canSaveReusable && (
                <SaveReusableDialog
                    open={savingReusable}
                    onOpenChange={setSavingReusable}
                    onSave={async (name) => {
                        const item = await saveReusable(name, [block]);
                        // The block becomes a reference to the new reusable block.
                        actions.replace(block.id, 'reusable', { ref: item.id });
                    }}
                />
            )}
        </div>
    );
}
