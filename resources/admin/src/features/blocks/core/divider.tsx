import { Minus } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { cn } from '../../../lib/utils';
import { ChoiceGroup, optionsOf } from '../FieldMessage';
import type { BlockEditProps, BlockEditor } from '../registry';

/** Attributes of the `divider` block (App\Core\Content\Blocks\Types\DividerBlock). */
export type DividerAttrs = { style: string };

const PREVIEW: Record<string, string> = {
    line: 'border-t border-border',
    short: 'mx-auto w-24 border-t-2 border-border',
    dots: 'border-t-4 border-dotted border-border mx-auto w-16',
    space: 'h-6',
};

function DividerEdit({ block, definition, onChange }: BlockEditProps<DividerAttrs>) {
    const { t } = useTranslation();
    const { style } = block.attrs;

    return (
        <div className="space-y-3">
            <div aria-hidden className="py-3">
                <div className={cn(PREVIEW[style] ?? PREVIEW.line)} />
            </div>
            <ChoiceGroup
                label={t('blocks.divider.style')}
                options={optionsOf(definition, 'style')}
                value={style}
                onChange={(value) => onChange({ style: value })}
                optionLabel={(option) =>
                    t(`blocks.divider.styles.${option}`, { defaultValue: option })
                }
            />
        </div>
    );
}

export const dividerEditor: BlockEditor<DividerAttrs> = {
    name: 'divider',
    labelKey: 'blocks.divider.label',
    icon: Minus,
    Edit: DividerEdit,
};
