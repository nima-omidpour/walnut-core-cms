import { Pilcrow } from 'lucide-react';
import { useId } from 'react';
import { useTranslation } from 'react-i18next';
import { FieldMessage, fieldOf } from '../FieldMessage';
import type { BlockEditProps, BlockEditor } from '../registry';
import { RichTextInput } from '../RichTextInput';
import type { RichText } from '../types';

/** Attributes of the `paragraph` block (App\Core\Content\Blocks\Types\ParagraphBlock). */
export type ParagraphAttrs = { text: RichText };

function ParagraphEdit({
    block,
    definition,
    onChange,
    errors,
    onEnter,
    onDeleteEmpty,
}: BlockEditProps<ParagraphAttrs>) {
    const { t } = useTranslation();
    const id = useId();

    return (
        <>
            <RichTextInput
                value={block.attrs.text}
                onChange={(text) => onChange({ text })}
                marks={fieldOf(definition, 'text')?.marks ?? []}
                label={t('blocks.paragraph.text')}
                placeholder={t('blocks.paragraph.placeholder')}
                className="text-lg leading-8"
                invalid={errors.text !== undefined}
                describedBy={errors.text === undefined ? undefined : `${id}-error`}
                onEnter={onEnter}
                onDeleteEmpty={onDeleteEmpty}
            />
            <FieldMessage id={`${id}-error`} error={errors.text} />
        </>
    );
}

export const paragraphEditor: BlockEditor<ParagraphAttrs> = {
    name: 'paragraph',
    labelKey: 'blocks.paragraph.label',
    icon: Pilcrow,
    Edit: ParagraphEdit,
};
