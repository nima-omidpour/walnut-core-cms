import {
    DndContext,
    KeyboardSensor,
    PointerSensor,
    closestCenter,
    useSensor,
    useSensors,
    type Announcements,
    type DragEndEvent,
    type DragStartEvent,
} from '@dnd-kit/core';
import {
    SortableContext,
    sortableKeyboardCoordinates,
    useSortable,
    verticalListSortingStrategy,
} from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';
import {
    ArrowDown,
    ArrowUp,
    GripVertical,
    IndentDecrease,
    IndentIncrease,
    Pencil,
    Trash2,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { useDirection } from '../../components/direction-provider';
import { Button } from '../../components/ui/button';
import { displayDigits } from '../../lib/digits';
import { availableMoves, dropTerm, subtreeIds, type FlatTerm, type TermMove } from './tree';

/** Width of one level of nesting, in pixels; a horizontal drag of this much changes the level. */
export const INDENT_WIDTH = 24;

export type TermTreeProps = {
    nodes: FlatTerm[];
    hierarchical: boolean;
    /** False: read only (no content.terms). */
    canManage: boolean;
    /** Disables moving while a save is on its way. */
    busy: boolean;
    label: string;
    onReorder: (nodes: FlatTerm[]) => void;
    onMove: (id: number, move: TermMove) => void;
    onEdit: (id: number) => void;
    onDelete: (node: FlatTerm) => void;
};

/**
 * The terms of one taxonomy as a nested list. Drag a row by its handle (sideways changes its
 * level), or use the move buttons; both keep children with their parent.
 */
export function TermTree({
    nodes,
    hierarchical,
    canManage,
    busy,
    label,
    onReorder,
    onMove,
    onEdit,
    onDelete,
}: TermTreeProps) {
    const { t, i18n } = useTranslation();
    const { dir } = useDirection();
    const [dragging, setDragging] = useState<number | null>(null);

    const sensors = useSensors(
        useSensor(PointerSensor, { activationConstraint: { distance: 5 } }),
        useSensor(KeyboardSensor, { coordinateGetter: sortableKeyboardCoordinates }),
    );

    // While a row is dragged, its children travel with it and are not drop targets.
    const hidden = useMemo(() => {
        if (dragging === null) {
            return new Set<number>();
        }
        const ids = subtreeIds(nodes, dragging);
        ids.delete(dragging);
        return ids;
    }, [nodes, dragging]);
    const visible = nodes.filter((node) => !hidden.has(node.id));

    const onDragStart = ({ active }: DragStartEvent) => setDragging(Number(active.id));

    const onDragEnd = ({ active, over, delta }: DragEndEvent) => {
        setDragging(null);
        if (over === null) {
            return;
        }
        // Nesting grows towards the inline end: to the left in Persian, to the right in English.
        const sideways = dir === 'rtl' ? -delta.x : delta.x;
        const next = dropTerm(
            nodes,
            Number(active.id),
            Number(over.id),
            sideways / INDENT_WIDTH,
            hierarchical,
        );
        if (next !== null) {
            onReorder(next);
        }
    };

    const nameOf = (id: string | number) => nodes.find((node) => node.id === Number(id))?.name;
    const position = (id: string | number) =>
        displayDigits(visible.findIndex((node) => node.id === Number(id)) + 1, i18n.language);
    const announcements: Announcements = {
        onDragStart: ({ active }) => t('terms.drag.picked', { name: nameOf(active.id) }),
        onDragOver: ({ over }) =>
            over === null ? undefined : t('terms.drag.over', { position: position(over.id) }),
        onDragEnd: ({ active, over }) =>
            over === null
                ? undefined
                : t('terms.drag.dropped', { name: nameOf(active.id), position: position(over.id) }),
        onDragCancel: () => t('terms.drag.cancelled'),
    };

    return (
        <DndContext
            sensors={sensors}
            collisionDetection={closestCenter}
            onDragStart={onDragStart}
            onDragEnd={onDragEnd}
            onDragCancel={() => setDragging(null)}
            accessibility={{
                announcements,
                screenReaderInstructions: { draggable: t('terms.drag.instructions') },
            }}
        >
            <SortableContext
                items={visible.map((node) => node.id)}
                strategy={verticalListSortingStrategy}
            >
                <ul aria-label={label} className="divide-y rounded-md border">
                    {visible.map((node) => (
                        <TermRow
                            key={node.id}
                            node={node}
                            moves={availableMoves(nodes, node.id, hierarchical)}
                            hierarchical={hierarchical}
                            canManage={canManage}
                            busy={busy}
                            onMove={onMove}
                            onEdit={onEdit}
                            onDelete={onDelete}
                        />
                    ))}
                </ul>
            </SortableContext>
        </DndContext>
    );
}

function TermRow({
    node,
    moves,
    hierarchical,
    canManage,
    busy,
    onMove,
    onEdit,
    onDelete,
}: {
    node: FlatTerm;
    moves: Record<TermMove, boolean>;
    hierarchical: boolean;
    canManage: boolean;
    busy: boolean;
    onMove: (id: number, move: TermMove) => void;
    onEdit: (id: number) => void;
    onDelete: (node: FlatTerm) => void;
}) {
    const { t } = useTranslation();
    const {
        attributes,
        listeners,
        setNodeRef,
        setActivatorNodeRef,
        transform,
        transition,
        isDragging,
    } = useSortable({ id: node.id, disabled: !canManage || busy });

    const moveButton = (move: TermMove, Icon: typeof ArrowUp) => (
        <Button
            type="button"
            variant="ghost"
            size="icon"

            disabled={busy || !moves[move]}
            aria-label={t(`terms.move.${move}`, { name: node.name })}
            title={t(`terms.move.${move}`, { name: node.name })}
            onClick={() => onMove(node.id, move)}
        >
            <Icon className="size-4 rtl:-scale-x-100" aria-hidden="true" />
        </Button>
    );

    return (
        <li
            ref={setNodeRef}
            data-term-id={node.id}
            data-depth={node.depth}
            aria-level={hierarchical ? node.depth + 1 : undefined}
            style={{
                transform: CSS.Translate.toString(transform),
                transition,
                paddingInlineStart: `${node.depth * INDENT_WIDTH + 8}px`,
            }}
            className={
                'flex flex-wrap items-center gap-x-2 gap-y-0.5 bg-background py-1.5 pe-2 first:rounded-t-md last:rounded-b-md' +
                (isDragging ? ' relative z-10 opacity-80 shadow-md' : '')
            }
        >
            {canManage && (
                <button
                    ref={setActivatorNodeRef}
                    type="button"
                    {...attributes}
                    {...listeners}
                    disabled={busy}
                    aria-label={t('terms.drag.handle', { name: node.name })}
                    className="cursor-grab touch-none rounded p-2 text-muted-foreground hover:bg-accent focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring disabled:cursor-default"
                >
                    <GripVertical className="size-4" aria-hidden="true" />
                </button>
            )}
            <div className="min-w-32 flex-1">
                <span className="block truncate font-medium">{node.name}</span>
                <span dir="ltr" className="block truncate text-start text-xs text-muted-foreground">
                    {node.slug}
                </span>
            </div>
            {canManage && (
                <div className="ms-auto flex flex-wrap items-center justify-end gap-0.5">
                    {moveButton('up', ArrowUp)}
                    {moveButton('down', ArrowDown)}
                    {hierarchical && moveButton('outdent', IndentDecrease)}
                    {hierarchical && moveButton('indent', IndentIncrease)}
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"

                        aria-label={t('terms.edit', { name: node.name })}
                        title={t('terms.edit', { name: node.name })}
                        onClick={() => onEdit(node.id)}
                    >
                        <Pencil className="size-4" aria-hidden="true" />
                    </Button>
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        className="text-destructive"
                        aria-label={t('terms.delete', { name: node.name })}
                        title={t('terms.delete', { name: node.name })}
                        onClick={() => onDelete(node)}
                    >
                        <Trash2 className="size-4" aria-hidden="true" />
                    </Button>
                </div>
            )}
        </li>
    );
}
