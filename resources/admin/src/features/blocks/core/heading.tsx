import { Heading } from 'lucide-react';
import { useId } from 'react';
import { useTranslation } from 'react-i18next';
import { Input } from '../../../components/ui/input';
import { displayDigits } from '../../../lib/digits';
import { ChoiceGroup, FieldMessage } from '../FieldMessage';
import type { BlockEditProps, BlockEditor } from '../registry';
import { RichTextInput } from '../RichTextInput';
import type { RichText } from '../types';

/** Attributes of the `heading` block (App\Core\Content\Blocks\Types\HeadingBlock). */
export type HeadingAttrs = {
    level: number;
    text: RichText;
    anchor: string;
};

const SIZES: Record<number, string> = {
    2: 'text-2xl',
    3: 'text-xl',
    4: 'text-lg',
    5: 'text-base',
    6: 'text-sm',
};

function HeadingEdit({
    block,
    definition,
    onChange,
    errors,
    onEnter,
}: BlockEditProps<HeadingAttrs>) {
    const { t, i18n } = useTranslation();
    const id = useId();
    const levels = (definition.fields.find((field) => field.name === 'level')?.options ??
        []) as number[];
    const marks = definition.fields.find((field) => field.name === 'text')?.marks ?? [];
    const { level, text, anchor } = block.attrs;

    return (
        <div className="space-y-3">
            <ChoiceGroup
                label={t('blocks.heading.level')}
                options={levels}
                value={level}
                onChange={(value) => onChange({ level: value })}
                optionLabel={(option) =>
                    t('blocks.heading.levelOption', { level: displayDigits(option, i18n.language) })
                }
            />
            <RichTextInput
                value={text}
                onChange={(value) => onChange({ text: value })}
                marks={marks}
                label={t('blocks.heading.text')}
                placeholder={t('blocks.heading.placeholder')}
                className={`font-bold ${SIZES[level] ?? SIZES[2]}`}
                invalid={errors.text !== undefined}
                describedBy={errors.text === undefined ? undefined : `${id}-text`}
                onEnter={onEnter}
            />
            <FieldMessage id={`${id}-text`} error={errors.text} />
            <div className="space-y-1">
                <label htmlFor={`${id}-anchor`} className="text-sm text-muted-foreground">
                    {t('blocks.heading.anchor')}
                </label>
                <Input
                    id={`${id}-anchor`}
                    dir="auto"
                    value={anchor}
                    placeholder={t('blocks.heading.anchorHint')}
                    aria-invalid={errors.anchor !== undefined}
                    aria-describedby={
                        errors.anchor === undefined ? undefined : `${id}-anchor-error`
                    }
                    onChange={(event) => onChange({ anchor: event.target.value })}
                />
                <FieldMessage id={`${id}-anchor-error`} error={errors.anchor} />
            </div>
        </div>
    );
}

export const headingEditor: BlockEditor<HeadingAttrs> = {
    name: 'heading',
    labelKey: 'blocks.heading.label',
    icon: Heading,
    Edit: HeadingEdit,
};
