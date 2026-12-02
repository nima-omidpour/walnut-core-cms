import { MousePointerClick } from 'lucide-react';
import { useId } from 'react';
import { useTranslation } from 'react-i18next';
import { Checkbox } from '../../../components/ui/checkbox';
import { Input } from '../../../components/ui/input';
import { ChoiceGroup, FieldMessage } from '../FieldMessage';
import type { BlockEditProps, BlockEditor } from '../registry';

/** Attributes of the `button` block (App\Core\Content\Blocks\Types\ButtonBlock). */
export type ButtonAttrs = {
    label: string;
    url: string;
    style: string;
    align: string;
    new_tab: boolean;
};

const options = (definition: BlockEditProps['definition'], name: string): string[] =>
    (definition.fields.find((field) => field.name === name)?.options ?? []).map(String);

function ButtonEdit({ block, definition, onChange, errors }: BlockEditProps<ButtonAttrs>) {
    const { t } = useTranslation();
    const id = useId();
    const { label, url, style, align, new_tab: newTab } = block.attrs;

    return (
        <div className="space-y-3">
            <div className="grid gap-3 sm:grid-cols-2">
                <div className="space-y-1">
                    <label htmlFor={`${id}-label`} className="text-sm text-muted-foreground">
                        {t('blocks.button.text')}
                    </label>
                    <Input
                        id={`${id}-label`}
                        dir="auto"
                        value={label}
                        placeholder={t('blocks.button.textPlaceholder')}
                        aria-invalid={errors.label !== undefined}
                        aria-describedby={
                            errors.label === undefined ? undefined : `${id}-label-error`
                        }
                        onChange={(event) => onChange({ label: event.target.value })}
                    />
                    <FieldMessage id={`${id}-label-error`} error={errors.label} />
                </div>
                <div className="space-y-1">
                    <label htmlFor={`${id}-url`} className="text-sm text-muted-foreground">
                        {t('blocks.button.url')}
                    </label>
                    <Input
                        id={`${id}-url`}
                        dir="ltr"
                        inputMode="url"
                        value={url}
                        placeholder={t('blocks.button.urlHint')}
                        aria-invalid={errors.url !== undefined}
                        aria-describedby={errors.url === undefined ? undefined : `${id}-url-error`}
                        onChange={(event) => onChange({ url: event.target.value.trim() })}
                    />
                    <FieldMessage id={`${id}-url-error`} error={errors.url} />
                </div>
            </div>
            <ChoiceGroup
                label={t('blocks.button.style')}
                options={options(definition, 'style')}
                value={style}
                onChange={(value) => onChange({ style: value })}
                optionLabel={(option) =>
                    t(`blocks.button.styles.${option}`, { defaultValue: option })
                }
            />
            <ChoiceGroup
                label={t('blocks.button.align')}
                options={options(definition, 'align')}
                value={align}
                onChange={(value) => onChange({ align: value })}
                optionLabel={(option) =>
                    t(`blocks.button.aligns.${option}`, { defaultValue: option })
                }
            />
            <label className="flex items-center gap-2 text-sm">
                <Checkbox
                    checked={newTab}
                    onChange={(event) => onChange({ new_tab: event.target.checked })}
                />
                {t('blocks.button.newTab')}
            </label>
        </div>
    );
}

export const buttonEditor: BlockEditor<ButtonAttrs> = {
    name: 'button',
    labelKey: 'blocks.button.label',
    icon: MousePointerClick,
    Edit: ButtonEdit,
};
