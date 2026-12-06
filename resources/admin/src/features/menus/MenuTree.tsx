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
    ExternalLink,
    GripVertical,
    IndentDecrease,
    IndentIncrease,
    Pencil,
    Trash2,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { typeLabel } from '../content-types/api';
import { useDirection } from '../../components/direction-provider';
import { Button } from '../../components/ui/button';
import { displayDigits } from '../../lib/digits';
import { cn } from '../../lib/utils';
import { INDENT_WIDTH } from '../terms/TermTree';
import { availableMoves, dropTerm, moveTerm, subtreeIds, type TermMove } from '../terms/tree';
import { isHidden, MAX_MENU_DEPTH, type BuilderItem } from './menu-tree';

/**
 * The items of a menu as a nested list. Drag a row by its handle (sideways changes its level),
 * or use the move buttons; children always move with their parent. At most three levels.
 */
export function MenuTree({
    items,
    busy,
    onChange,
    onEdit,
    onRemove,
}: {
    items: BuilderItem[];
    busy: boolean;
    onChange: (items: BuilderItem[]) => void;
    onEdit: (item: BuilderItem) => void;
    onRemove: (item: BuilderItem) => void;
}) {
    const { t, i18n } = useTranslation();
    const { dir } = useDirection();
    const [dragging, setDragging] = useState<number | null>(null);

    const sensors = useSensors(
        useSensor(PointerSensor, { activationConstraint: { distance: 5 } }),
        useSensor(KeyboardSensor, { coordinateGetter: sortableKeyboardCoordinates }),
    );

    const hidden = useMemo(() => {
        if (dragging === null) {
            return new Set<number>();
        }
        const ids = subtreeIds(items, dragging);
        ids.delete(dragging);
        return ids;
    }, [items, dragging]);
    const visible = items.filter((item) => !hidden.has(item.id));

    const onDragStart = ({ active }: DragStartEvent) => setDragging(Number(active.id));

    const onDragEnd = ({ active, over, delta }: DragEndEvent) => {
        setDragging(null);
        if (over === null) {
            return;
        }
        // Nesting grows towards the inline end: to the left in Persian, to the right in English.
        const sideways = dir === 'rtl' ? -delta.x : delta.x;
        const next = dropTerm(
            items,
            Number(active.id),
            Number(over.id),
            sideways / INDENT_WIDTH,
            true,
            MAX_MENU_DEPTH,
        );
        if (next !== null) {
            onChange(next);
        }
    };

    const move = (id: number, direction: TermMove) => {
        const next = moveTerm(items, id, direction, true, MAX_MENU_DEPTH);
        if (next !== null) {
            onChange(next);
        }
    };

    const labelOf = (id: string | number) => items.find((item) => item.id === Number(id))?.label;
    const position = (id: string | number) =>
        displayDigits(visible.findIndex((item) => item.id === Number(id)) + 1, i18n.language);
    const announcements: Announcements = {
        onDragStart: ({ active }) => t('terms.drag.picked', { name: labelOf(active.id) }),
        onDragOver: ({ over }) =>
            over === null ? undefined : t('terms.drag.over', { position: position(over.id) }),
        onDragEnd: ({ active, over }) =>
            over === null
                ? undefined
                : t('terms.drag.dropped', {
                      name: labelOf(active.id),
                      position: position(over.id),
                  }),
        onDragCancel: () => t('terms.drag.cancelled'),
    };

    if (items.length === 0) {
        return (
            <p className="rounded-md border border-dashed p-6 text-center text-sm text-muted-foreground">
                {t('menus.builder.empty')}
            </p>
        );
    }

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
                items={visible.map((item) => item.id)}
                strategy={verticalListSortingStrategy}
            >
                <ul
                    aria-label={t('menus.builder.structure')}
                    className="divide-y rounded-md border"
                >
                    {visible.map((item) => (
                        <MenuRow
                            key={item.id}
                            item={item}
                            moves={availableMoves(items, item.id, true, MAX_MENU_DEPTH)}
                            busy={busy}
                            onMove={move}
                            onEdit={onEdit}
                            onRemove={onRemove}
                        />
                    ))}
                </ul>
            </SortableContext>
        </DndContext>
    );
}

function MenuRow({
    item,
    moves,
    busy,
    onMove,
    onEdit,
    onRemove,
}: {
    item: BuilderItem;
    moves: Record<TermMove, boolean>;
    busy: boolean;
    onMove: (id: number, move: TermMove) => void;
    onEdit: (item: BuilderItem) => void;
    onRemove: (item: BuilderItem) => void;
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
    } = useSortable({ id: item.id, disabled: busy });

    const moveButton = (direction: TermMove, Icon: typeof ArrowUp) => (
        <Button
            type="button"
            variant="ghost"
            size="icon"
            disabled={busy || !moves[direction]}
            aria-label={t(`terms.move.${direction}`, { name: item.label })}
            title={t(`terms.move.${direction}`, { name: item.label })}
            onClick={() => onMove(item.id, direction)}
        >
            <Icon className="size-4 rtl:-scale-x-100" aria-hidden="true" />
        </Button>
    );

    const hiddenOnSite = isHidden(item);
    const target =
        item.type === 'url'
            ? item.url
            : item.entry === null
              ? t('menus.item.entryDeleted')
              : `${t(`menus.item.types.${item.entry.type}`, { defaultValue: typeLabel(item.entry.type) })}: ${item.entry.title}`;

    return (
        <li
            ref={setNodeRef}
            aria-level={item.depth + 1}
            style={{
                transform: CSS.Translate.toString(transform),
                transition,
                paddingInlineStart: `${item.depth * INDENT_WIDTH + 8}px`,
            }}
            className={cn(
                'flex flex-wrap items-center gap-x-2 gap-y-0.5 bg-background py-1.5 pe-2 first:rounded-t-md last:rounded-b-md',
                isDragging && 'relative z-10 opacity-80 shadow-md',
            )}
        >
            <button
                ref={setActivatorNodeRef}
                type="button"
                {...attributes}
                {...listeners}
                disabled={busy}
                aria-label={t('terms.drag.handle', { name: item.label })}
                className="cursor-grab touch-none rounded p-2 text-muted-foreground sm:p-1 hover:bg-accent focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring disabled:cursor-default"
            >
                <GripVertical className="size-4" aria-hidden="true" />
            </button>
            <div className="min-w-32 flex-1">
                <span className="flex items-center gap-1.5">
                    <span className="truncate font-medium">{item.label}</span>
                    {item.new_tab && (
                        <ExternalLink
                            className="size-3.5 shrink-0 text-muted-foreground"
                            aria-label={t('menus.item.newTabShort')}
                        />
                    )}
                    {hiddenOnSite && (
                        <span className="shrink-0 rounded-full bg-warning px-2 py-0.5 text-xs text-warning-foreground">
                            {t('menus.item.hidden')}
                        </span>
                    )}
                </span>
                <span
                    dir={item.type === 'url' ? 'ltr' : undefined}
                    className="block truncate text-start text-xs text-muted-foreground"
                >
                    {target}
                </span>
            </div>
            <div className="ms-auto flex shrink-0 items-center gap-0.5">
                {moveButton('up', ArrowUp)}
                {moveButton('down', ArrowDown)}
                {moveButton('outdent', IndentDecrease)}
                {moveButton('indent', IndentIncrease)}
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    disabled={busy}
                    aria-label={t('menus.item.edit', { name: item.label })}
                    title={t('menus.item.edit', { name: item.label })}
                    onClick={() => onEdit(item)}
                >
                    <Pencil className="size-4" aria-hidden="true" />
                </Button>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    className="text-destructive"
                    disabled={busy}
                    aria-label={t('menus.item.remove', { name: item.label })}
                    title={t('menus.item.remove', { name: item.label })}
                    onClick={() => onRemove(item)}
                >
                    <Trash2 className="size-4" aria-hidden="true" />
                </Button>
            </div>
        </li>
    );
}
