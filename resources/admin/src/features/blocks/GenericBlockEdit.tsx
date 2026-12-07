import { ChevronDown, ChevronUp, Plus, X } from 'lucide-react';
import { useId } from 'react';
import { useTranslation } from 'react-i18next';
import { autoDir } from '../../lib/utils';
import { Button } from '../../components/ui/button';
import { Checkbox } from '../../components/ui/checkbox';
import { Input } from '../../components/ui/input';
import { displayDigits } from '../../lib/digits';
import type { BlockFieldData } from '../../types/generated';
import { useMediaSource } from './context';
import { MediaChooser, MediaPreview } from './core/MediaChooser';
import { FieldMessage } from './FieldMessage';
import type { BlockEditProps } from './registry';
import { RichTextInput } from './RichTextInput';
import { attrsErrors, defaultAttrs } from './schema';
import type { BlockAttrs, FieldError, RichText } from './types';

const CONTROL =
    'w-full rounded-md border border-input bg-card px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring';

/**
 * The form for a block that has no editor of its own (a module's block declared only in PHP):
 * one control per field, labelled with the server's field labels (ADR 0007).
 */
export function GenericBlockEdit({ block, definition, onChange, errors }: BlockEditProps) {
    return (
        <div className="space-y-3">
            {definition.fields.map((field) => (
                <GenericField
                    key={field.name}
                    field={field}
                    value={block.attrs[field.name]}
                    error={errors[field.name]}
                    onChange={(value) => onChange({ [field.name]: value })}
                />
            ))}
        </div>
    );
}

function GenericField({
    field,
    value,
    error,
    onChange,
}: {
    field: BlockFieldData;
    value: unknown;
    error: FieldError | undefined;
    onChange: (value: unknown) => void;
}) {
    const id = useId();
    const errorId = `${id}-error`;
    const describedBy = error === undefined ? undefined : errorId;

    if (field.type === 'boolean') {
        return (
            <div className="space-y-1">
                <label className="flex items-center gap-2 text-sm">
                    <Checkbox
                        checked={value === true}
                        onChange={(event) => onChange(event.target.checked)}
                    />
                    {field.label}
                </label>
                <FieldMessage id={errorId} error={error} />
            </div>
        );
    }

    if (field.type === 'list') {
        return <GenericList field={field} value={value} error={error} onChange={onChange} />;
    }

    if (field.type === 'media') {
        return (
            <div className="space-y-1">
                <p className="text-sm text-muted-foreground">{field.label}</p>
                <GenericMedia label={field.label} value={value} onChange={onChange} />
                <FieldMessage id={errorId} error={error} />
            </div>
        );
    }

    let control;
    switch (field.type) {
        case 'rich_text':
            control = (
                <RichTextInput
                    value={Array.isArray(value) ? (value as RichText) : []}
                    onChange={onChange}
                    marks={field.marks ?? []}
                    label={field.label}
                    invalid={error !== undefined}
                    describedBy={describedBy}
                />
            );
            break;
        case 'text':
            control = (
                <textarea
                    id={id}
                    dir={autoDir(value)}
                    rows={3}
                    className={CONTROL}
                    value={typeof value === 'string' ? value : ''}
                    aria-invalid={error !== undefined}
                    aria-describedby={describedBy}
                    onChange={(event) => onChange(event.target.value)}
                />
            );
            break;
        case 'enum':
            control = (
                <select
                    id={id}
                    className={CONTROL}
                    value={String(value)}
                    aria-invalid={error !== undefined}
                    aria-describedby={describedBy}
                    onChange={(event) =>
                        onChange(
                            (field.options ?? []).find(
                                (option) => String(option) === event.target.value,
                            ),
                        )
                    }
                >
                    {(field.options ?? []).map((option) => (
                        <option key={option} value={String(option)}>
                            {option}
                        </option>
                    ))}
                </select>
            );
            break;
        case 'integer':
            control = (
                <Input
                    id={id}
                    inputMode="numeric"
                    dir="ltr"
                    value={typeof value === 'number' ? String(value) : ''}
                    aria-invalid={error !== undefined}
                    aria-describedby={describedBy}
                    onChange={(event) => {
                        const text = event.target.value.trim();
                        onChange(text === '' ? null : Number(text));
                    }}
                />
            );
            break;
        default:
            control = (
                <Input
                    id={id}
                    dir={field.type === 'url' ? 'ltr' : 'auto'}
                    value={typeof value === 'string' ? value : ''}
                    aria-invalid={error !== undefined}
                    aria-describedby={describedBy}
                    onChange={(event) => onChange(event.target.value)}
                />
            );
    }

    return (
        <div className="space-y-1">
            {field.type !== 'rich_text' && (
                <label htmlFor={id} className="text-sm text-muted-foreground">
                    {field.label}
                </label>
            )}
            {control}
            <FieldMessage id={errorId} error={error} />
        </div>
    );
}

/** One image from the media library: choose it, then replace or remove it. */
function GenericMedia({
    label,
    value,
    onChange,
}: {
    label: string;
    value: unknown;
    onChange: (value: number | null) => void;
}) {
    const { t } = useTranslation();
    const media = useMediaSource();

    if (typeof value !== 'number') {
        return (
            <MediaChooser
                multiple={false}
                label={t('blocks.media.choose')}
                onPick={(items) => onChange(items[0]?.id ?? null)}
            />
        );
    }

    const replace = async () => {
        const [item] = (await media?.pick({ multiple: false })) ?? [];
        if (item !== undefined) {
            onChange(item.id);
        }
    };

    return (
        <div className="space-y-2">
            <MediaPreview id={value} alt={label} className="aspect-video w-full max-w-xs" />
            <div className="flex gap-2">
                <Button
                    variant="outline"
                    size="sm"
                    disabled={media === null}
                    onClick={() => void replace()}
                >
                    {t('blocks.media.replace')}
                </Button>
                <Button variant="ghost" size="sm" onClick={() => onChange(null)}>
                    {t('blocks.media.remove')}
                </Button>
            </div>
        </div>
    );
}

/** The items of a list field: add, remove, reorder, and the same controls inside each one. */
function GenericList({
    field,
    value,
    error,
    onChange,
}: {
    field: BlockFieldData;
    value: unknown;
    error: FieldError | undefined;
    onChange: (value: BlockAttrs[]) => void;
}) {
    const { t, i18n } = useTranslation();
    const id = useId();
    const items = Array.isArray(value) ? (value as BlockAttrs[]) : [];
    const fields = field.fields ?? [];
    const itemErrors = items.map((item) => attrsErrors({ fields }, item));
    // A problem inside an item is shown there; only the list's own limits are shown below it.
    const listError = itemErrors.some((errors) => Object.keys(errors).length > 0)
        ? undefined
        : error;

    const move = (index: number, offset: number) => {
        const next = [...items];
        const [moved] = next.splice(index, 1);
        if (moved !== undefined) {
            next.splice(index + offset, 0, moved);
            onChange(next);
        }
    };

    return (
        <div role="group" aria-labelledby={`${id}-label`} className="space-y-2">
            <p id={`${id}-label`} className="text-sm text-muted-foreground">
                {field.label}
            </p>
            {items.length === 0 && (
                <p className="text-sm text-muted-foreground">{t('blocks.list.empty')}</p>
            )}
            <ol className="space-y-3">
                {items.map((item, index) => {
                    const number = displayDigits(index + 1, i18n.language);
                    const name = t('blocks.list.item', { number });

                    return (
                        // Items have no id of their own; the position is their identity here.
                        <li
                            key={index}
                            aria-label={name}
                            className="space-y-3 rounded-md border border-input p-3"
                        >
                            <div className="flex items-center justify-between">
                                <span className="text-sm font-medium">{name}</span>
                                <div className="flex gap-1">
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        aria-label={t('blocks.list.moveUp', { number })}
                                        disabled={index === 0}
                                        onClick={() => move(index, -1)}
                                    >
                                        <ChevronUp className="size-4" aria-hidden />
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        aria-label={t('blocks.list.moveDown', { number })}
                                        disabled={index === items.length - 1}
                                        onClick={() => move(index, 1)}
                                    >
                                        <ChevronDown className="size-4" aria-hidden />
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        aria-label={t('blocks.list.remove', { number })}
                                        onClick={() =>
                                            onChange(items.filter((_, i) => i !== index))
                                        }
                                    >
                                        <X className="size-4" aria-hidden />
                                    </Button>
                                </div>
                            </div>
                            {fields.map((sub) => (
                                <GenericField
                                    key={sub.name}
                                    field={sub}
                                    value={item[sub.name] ?? sub.default}
                                    error={itemErrors[index]?.[sub.name]}
                                    onChange={(next) =>
                                        onChange(
                                            items.map((other, i) =>
                                                i === index
                                                    ? { ...other, [sub.name]: next }
                                                    : other,
                                            ),
                                        )
                                    }
                                />
                            ))}
                        </li>
                    );
                })}
            </ol>
            <FieldMessage id={`${id}-error`} error={listError} />
            <Button
                variant="outline"
                size="sm"
                disabled={field.max !== null && items.length >= field.max}
                onClick={() => onChange([...items, defaultAttrs({ fields })])}
            >
                <Plus className="size-4" aria-hidden />
                {t('blocks.list.add')}
            </Button>
        </div>
    );
}
