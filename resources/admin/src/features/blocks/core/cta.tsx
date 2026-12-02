import { Megaphone } from 'lucide-react';
import { useId } from 'react';
import { useTranslation } from 'react-i18next';
import { Checkbox } from '../../../components/ui/checkbox';
import { cn } from '../../../lib/utils';
import { ChoiceGroup, FieldMessage, TextField, fieldOf, optionsOf } from '../FieldMessage';
import type { BlockEditProps, BlockEditor } from '../registry';
import { RichTextInput } from '../RichTextInput';
import type { RichText } from '../types';

/** Attributes of the `cta` block (App\Core\Content\Blocks\Types\CtaBlock). */
export type CtaAttrs = {
    title: string;
    text: RichText;
    button_label: string;
    button_url: string;
    new_tab: boolean;
    tone: string;
};

function CtaEdit({ block, definition, onChange, errors }: BlockEditProps<CtaAttrs>) {
    const { t } = useTranslation();
    const id = useId();
    const attrs = block.attrs;

    return (
        <div
            className={cn(
                'space-y-3 rounded-md p-4',
                attrs.tone === 'accent' ? 'bg-highlight' : 'border border-input bg-muted',
            )}
        >
            <TextField
                label={t('blocks.cta.title')}
                value={attrs.title}
                placeholder={t('blocks.cta.titlePlaceholder')}
                className="text-lg font-bold"
                error={errors.title}
                onChange={(title) => onChange({ title })}
            />
            <RichTextInput
                value={attrs.text}
                onChange={(text) => onChange({ text })}
                marks={fieldOf(definition, 'text')?.marks ?? []}
                label={t('blocks.cta.text')}
                placeholder={t('blocks.cta.textPlaceholder')}
                invalid={errors.text !== undefined}
                describedBy={errors.text === undefined ? undefined : `${id}-text`}
            />
            <FieldMessage id={`${id}-text`} error={errors.text} />
            <div className="grid gap-3 sm:grid-cols-2">
                <TextField
                    label={t('blocks.button.text')}
                    value={attrs.button_label}
                    placeholder={t('blocks.button.textPlaceholder')}
                    error={errors.button_label}
                    onChange={(value) => onChange({ button_label: value })}
                />
                <TextField
                    label={t('blocks.cta.buttonUrl')}
                    value={attrs.button_url}
                    placeholder={t('blocks.button.urlHint')}
                    dir="ltr"
                    inputMode="url"
                    error={errors.button_url}
                    onChange={(value) => onChange({ button_url: value.trim() })}
                />
            </div>
            <label className="flex items-center gap-2 text-sm">
                <Checkbox
                    checked={attrs.new_tab}
                    onChange={(event) => onChange({ new_tab: event.target.checked })}
                />
                {t('blocks.button.newTab')}
            </label>
            <ChoiceGroup
                label={t('blocks.cta.tone')}
                options={optionsOf(definition, 'tone')}
                value={attrs.tone}
                onChange={(tone) => onChange({ tone })}
                optionLabel={(option) => t(`blocks.cta.tones.${option}`, { defaultValue: option })}
            />
        </div>
    );
}

export const ctaEditor: BlockEditor<CtaAttrs> = {
    name: 'cta',
    labelKey: 'blocks.cta.label',
    icon: Megaphone,
    Edit: CtaEdit,
};
