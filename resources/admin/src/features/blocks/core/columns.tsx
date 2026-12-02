import { Columns3, RectangleVertical } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { Checkbox } from '../../../components/ui/checkbox';
import { displayDigits } from '../../../lib/digits';
import type { BlockTypeData } from '../../../types/generated';
import { BlockList } from '../BlockList';
import { useBlockEditor } from '../context';
import { ChoiceGroup, FieldMessage, optionsOf } from '../FieldMessage';
import type { BlockEditProps, BlockEditor } from '../registry';
import { createBlock } from '../schema';
import type { BlockNode } from '../types';

/** Attributes of the `columns` block (App\Core\Content\Blocks\Types\ColumnsBlock). */
export type ColumnsAttrs = { layout: string; gap: string; stack_on_mobile: boolean };

export const columnCount = (layout: string): number => layout.split('-').length;

/**
 * Columns for a layout: new empty columns are added, and when there are too many the blocks of
 * the extra columns move into the last one kept, so changing the layout never loses content.
 */
export function resizeColumns(
    columns: readonly BlockNode[],
    count: number,
    column: BlockTypeData,
): BlockNode[] {
    if (columns.length === count) {
        return [...columns];
    }
    if (columns.length < count) {
        return [
            ...columns,
            ...Array.from({ length: count - columns.length }, () => ({
                ...createBlock(column),
                children: [],
            })),
        ];
    }

    const kept = columns.slice(0, count);
    const moved = columns.slice(count).flatMap((extra) => extra.children ?? []);
    const last = kept[count - 1]!;

    return [...kept.slice(0, -1), { ...last, children: [...(last.children ?? []), ...moved] }];
}

function ColumnsEdit({
    block,
    definition,
    onChange,
    onChildrenChange,
    errors,
}: BlockEditProps<ColumnsAttrs>) {
    const { t, i18n } = useTranslation();
    const { definitions } = useBlockEditor();
    const column = definitions.get('column');
    const { layout, gap, stack_on_mobile: stack } = block.attrs;
    const columns = block.children ?? [];
    const widths = layout.split('-');

    const layoutLabel = (option: string) =>
        option
            .split('-')
            .map((part) => displayDigits(part, i18n.language))
            .join(' / ');

    const changeLayout = (next: string) => {
        onChange({ layout: next });
        if (column !== undefined) {
            onChildrenChange((current) => resizeColumns(current, columnCount(next), column));
        }
    };

    return (
        <div className="space-y-3">
            <div className="flex flex-wrap items-center gap-3">
                <ChoiceGroup
                    label={t('blocks.columns.layout')}
                    options={optionsOf(definition, 'layout')}
                    value={layout}
                    onChange={changeLayout}
                    optionLabel={layoutLabel}
                />
                <ChoiceGroup
                    label={t('blocks.columns.gap')}
                    options={optionsOf(definition, 'gap')}
                    value={gap}
                    onChange={(value) => onChange({ gap: value })}
                    optionLabel={(option) =>
                        t(`blocks.columns.gaps.${option}`, { defaultValue: option })
                    }
                />
                <label className="flex items-center gap-2 text-sm">
                    <Checkbox
                        checked={stack}
                        onChange={(event) => onChange({ stack_on_mobile: event.target.checked })}
                    />
                    {t('blocks.columns.stack')}
                </label>
            </div>
            <FieldMessage id={`${block.id}-layout`} error={errors.layout} />
            <div
                className="grid gap-3"
                // Grid columns follow the writing direction: the first column is on the start side.
                style={{
                    gridTemplateColumns: widths.map((width) => `minmax(0, ${width}fr)`).join(' '),
                }}
            >
                {column !== undefined &&
                    columns.map((child, index) => {
                        const label = t('blocks.columns.column', {
                            number: displayDigits(index + 1, i18n.language),
                        });
                        return (
                            <div
                                key={child.id}
                                role="group"
                                aria-label={label}
                                className="rounded-md border border-dashed border-input p-2"
                            >
                                <BlockList
                                    blocks={child.children ?? []}
                                    parent={column}
                                    label={label}
                                    onChange={(update) =>
                                        onChildrenChange((current) =>
                                            current.map((c) =>
                                                c.id === child.id
                                                    ? { ...c, children: update(c.children ?? []) }
                                                    : c,
                                            ),
                                        )
                                    }
                                />
                            </div>
                        );
                    })}
            </div>
        </div>
    );
}

export const columnsEditor: BlockEditor<ColumnsAttrs> = {
    name: 'columns',
    labelKey: 'blocks.columns.label',
    icon: Columns3,
    Edit: ColumnsEdit,
    // New columns start with one column per part of the default layout.
    create: (block, definitions) => {
        const column = definitions.get('column');
        return column === undefined
            ? block
            : { ...block, children: resizeColumns([], columnCount(block.attrs.layout), column) };
    },
};

/** A column is edited inside its columns block; on its own it is just its list of blocks. */
function ColumnEdit({ block, definition, onChildrenChange }: BlockEditProps) {
    const { t } = useTranslation();

    return (
        <BlockList
            blocks={block.children ?? []}
            parent={definition}
            label={t('blocks.column.label')}
            onChange={onChildrenChange}
        />
    );
}

export const columnEditor: BlockEditor = {
    name: 'column',
    labelKey: 'blocks.column.label',
    icon: RectangleVertical,
    Edit: ColumnEdit,
    hidden: true,
};
