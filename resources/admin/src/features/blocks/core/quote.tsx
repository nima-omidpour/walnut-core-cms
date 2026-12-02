import { Quote } from 'lucide-react';
import { useId } from 'react';
import { useTranslation } from 'react-i18next';
import { FieldMessage, TextField, fieldOf } from '../FieldMessage';
import type { BlockEditProps, BlockEditor } from '../registry';
import { RichTextInput } from '../RichTextInput';
import type { RichText } from '../types';

/** Attributes of the `quote` block (App\Core\Content\Blocks\Types\QuoteBlock). */
export type QuoteAttrs = { text: RichText; citation: string };

function QuoteEdit({ block, definition, onChange, errors, onEnter }: BlockEditProps<QuoteAttrs>) {
    const { t } = useTranslation();
    const id = useId();

    return (
        <blockquote className="space-y-3 border-s-4 border-primary ps-4">
            <RichTextInput
                value={block.attrs.text}
                onChange={(text) => onChange({ text })}
                marks={fieldOf(definition, 'text')?.marks ?? []}
                label={t('blocks.quote.text')}
                placeholder={t('blocks.quote.placeholder')}
                className="text-lg italic"
                invalid={errors.text !== undefined}
                describedBy={errors.text === undefined ? undefined : `${id}-error`}
                onEnter={onEnter}
            />
            <FieldMessage id={`${id}-error`} error={errors.text} />
            <TextField
                label={t('blocks.quote.citation')}
                value={block.attrs.citation}
                placeholder={t('blocks.quote.citationPlaceholder')}
                error={errors.citation}
                onChange={(citation) => onChange({ citation })}
            />
        </blockquote>
    );
}

export const quoteEditor: BlockEditor<QuoteAttrs> = {
    name: 'quote',
    labelKey: 'blocks.quote.label',
    icon: Quote,
    Edit: QuoteEdit,
};
