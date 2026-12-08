import { ArrowDown, ArrowUp, ChevronDown, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { useFieldArray, useFormContext, useFormState, useWatch } from 'react-hook-form';
import { useTranslation } from 'react-i18next';
import {
    CheckboxField,
    FormField,
    InputField,
    NumberField,
    SelectField,
} from '../../components/form/FormField';
import { Button } from '../../components/ui/button';
import { Checkbox } from '../../components/ui/checkbox';
import { formatNumber } from '../../lib/digits';
import { cn } from '../../lib/utils';
import {
    FIELD_TYPES,
    FIELD_WIDTHS,
    FILE_EXTENSIONS,
    hasOptions,
    newField,
    type EditorValues,
} from './form-schema';
import { TextareaField } from './TextareaField';

/** The fields of a form: add, change, reorder and remove them. */
export function FieldsDesigner() {
    const { t } = useTranslation();
    const { control, getValues } = useFormContext<EditorValues>();
    const { fields, append, remove, move } = useFieldArray({ control, name: 'fields' });
    const { errors } = useFormState({ control, name: 'fields' });
    // The field-array ids of the open cards.
    const [open, setOpen] = useState<ReadonlySet<string>>(new Set());
    // True while the last field is still to be filled in, as the only one of a new form is.
    const [openNext, setOpenNext] = useState(() => {
        const current = getValues('fields');
        return current.length === 1 && current[0]?.label === '';
    });

    function toggle(id: string) {
        setOpen((current) => {
            const next = new Set(current);
            if (!next.delete(id)) {
                next.add(id);
            }
            return next;
        });
    }

    const rootMessage = errors.fields?.root?.message ?? errors.fields?.message;

    return (
        <section aria-labelledby="form-fields" className="space-y-3">
            <h2 id="form-fields" className="text-lg font-semibold">
                {t('forms.editor.fields')}
            </h2>
            {rootMessage !== undefined && (
                <p role="alert" className="text-sm text-destructive">
                    {rootMessage}
                </p>
            )}
            <ol className="space-y-3">
                {fields.map((field, index) => {
                    // A new field opens for filling in; one with a problem opens to show it.
                    const isOpen =
                        open.has(field.id) ||
                        (openNext && index === fields.length - 1) ||
                        errors.fields?.[index] !== undefined;

                    return (
                        <FieldCard
                            key={field.id}
                            index={index}
                            count={fields.length}
                            open={isOpen}
                            onToggle={() => {
                                if (openNext && index === fields.length - 1) {
                                    setOpenNext(false);
                                } else {
                                    toggle(field.id);
                                }
                            }}
                            onMove={(to) => {
                                setOpenNext(false);
                                move(index, to);
                            }}
                            onRemove={() => {
                                setOpenNext(false);
                                remove(index);
                            }}
                        />
                    );
                })}
            </ol>
            <Button
                variant="outline"
                onClick={() => {
                    setOpenNext(true);
                    append(newField(getValues('fields')));
                }}
            >
                <Plus className="size-[18px]" aria-hidden="true" />
                {t('forms.editor.addField')}
            </Button>
        </section>
    );
}

function FieldCard({
    index,
    count,
    open,
    onToggle,
    onMove,
    onRemove,
}: {
    index: number;
    count: number;
    open: boolean;
    onToggle: () => void;
    onMove: (to: number) => void;
    onRemove: () => void;
}) {
    const { t, i18n } = useTranslation();
    const { control } = useFormContext<EditorValues>();
    const label = useWatch({ control, name: `fields.${index}.label` });
    const type = useWatch({ control, name: `fields.${index}.type` });
    const title =
        label.trim() ||
        t('forms.editor.untitled', { shown: formatNumber(index + 1, i18n.language) });
    const name = (key: string) => `fields.${index}.${key}`;

    return (
        <li className="rounded-lg border bg-card">
            <div className="flex items-center gap-1 p-2">
                <button
                    type="button"
                    aria-expanded={open}
                    onClick={onToggle}
                    className="flex min-h-11 min-w-0 flex-1 items-center gap-2 rounded-md px-2 text-start focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                >
                    <ChevronDown
                        className={cn('size-4 shrink-0 transition-transform', open && 'rotate-180')}
                        aria-hidden="true"
                    />
                    <span className="truncate font-medium">{title}</span>
                    <span className="shrink-0 rounded-full bg-muted px-2 py-0.5 text-xs">
                        {t(`forms.types.${type}`)}
                    </span>
                </button>
                <Button
                    variant="ghost"
                    size="icon"
                    disabled={index === 0}
                    aria-label={t('forms.editor.moveUp', { name: title })}
                    onClick={() => onMove(index - 1)}
                >
                    <ArrowUp className="size-4" aria-hidden="true" />
                </Button>
                <Button
                    variant="ghost"
                    size="icon"
                    disabled={index === count - 1}
                    aria-label={t('forms.editor.moveDown', { name: title })}
                    onClick={() => onMove(index + 1)}
                >
                    <ArrowDown className="size-4" aria-hidden="true" />
                </Button>
                <Button
                    variant="ghost"
                    size="icon"
                    className="text-destructive hover:text-destructive"
                    aria-label={t('forms.editor.removeField', { name: title })}
                    onClick={onRemove}
                >
                    <Trash2 className="size-4" aria-hidden="true" />
                </Button>
            </div>

            <div className={cn('grid gap-4 border-t p-4 sm:grid-cols-2', !open && 'hidden')}>
                <InputField name={name('label')} label={t('forms.editor.label')} required />
                <SelectField
                    name={name('type')}
                    label={t('forms.editor.type')}
                    options={FIELD_TYPES.map((value) => ({
                        value,
                        label: t(`forms.types.${value}`),
                    }))}
                />
                <SelectField
                    name={name('width')}
                    label={t('forms.editor.width')}
                    options={FIELD_WIDTHS.map((value) => ({
                        value,
                        label: t(`forms.widths.${value}`),
                    }))}
                />
                <InputField
                    name={name('name')}
                    label={t('forms.editor.key')}
                    description={t('forms.editor.keyHint')}
                    dir="ltr"
                />
                <CheckboxField name={name('required')} label={t('forms.editor.required')} />

                {hasOptions(type) && (
                    <TextareaField
                        name={name('options')}
                        label={t('forms.editor.options')}
                        description={t('forms.editor.optionsHint')}
                        className="sm:col-span-2"
                    />
                )}
                {!['checkbox', 'radio', 'file'].includes(type) && (
                    <InputField name={name('placeholder')} label={t('forms.editor.placeholder')} />
                )}
                {['text', 'textarea'].includes(type) && (
                    <NumberField name={name('max_length')} label={t('forms.editor.maxLength')} />
                )}
                {type === 'file' && (
                    <>
                        <NumberField
                            name={name('max_size_mb')}
                            label={t('forms.editor.maxSize')}
                            description={t('forms.editor.maxSizeHint')}
                        />
                        <ExtensionsField name={name('extensions')} />
                    </>
                )}
                <InputField
                    name={name('help')}
                    label={t('forms.editor.help')}
                    className="sm:col-span-2"
                />
            </div>
        </li>
    );
}

/** Which kinds of file an attachment field accepts. */
function ExtensionsField({ name }: { name: string }) {
    const { t } = useTranslation();

    return (
        <FormField name={name} label={t('forms.editor.extensions')} className="sm:col-span-2">
            {({ value, onChange, id }) => {
                const chosen = Array.isArray(value) ? (value as string[]) : [];

                return (
                    <div id={id} role="group" className="flex flex-wrap gap-x-4 gap-y-2" dir="ltr">
                        {FILE_EXTENSIONS.map((extension) => (
                            <label key={extension} className="flex items-center gap-1.5 text-sm">
                                <Checkbox
                                    checked={chosen.includes(extension)}
                                    onChange={(event) =>
                                        onChange(
                                            event.target.checked
                                                ? [...chosen, extension]
                                                : chosen.filter((item) => item !== extension),
                                        )
                                    }
                                />
                                {extension}
                            </label>
                        ))}
                    </div>
                );
            }}
        </FormField>
    );
}
