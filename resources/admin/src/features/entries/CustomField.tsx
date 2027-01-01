import { FileText, ImageIcon, MapPin, TriangleAlert, X } from 'lucide-react';
import { lazy, Suspense, useId, useState } from 'react';
import { Controller, useFormContext, useWatch } from 'react-hook-form';
import { useTranslation } from 'react-i18next';
import { FormField } from '../../components/form/FormField';
import { Button } from '../../components/ui/button';
import { Checkbox } from '../../components/ui/checkbox';
import { Input } from '../../components/ui/input';
import { JalaliDatePicker } from '../../components/ui/jalali-date-picker';
import { NumberInput } from '../../components/ui/number-input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '../../components/ui/select';
import { displayDigits, toLatinDigits } from '../../lib/digits';
import type { ContentFieldData, ContentFieldMapData } from '../../types/generated';
import type { MediaSource } from '../blocks/context';
import { dayToInstant, instantToDay } from './day';
import { NONE, textareaClass } from './field-control';
import type { EntryFormValues } from './form';
import { useRowOptions } from './use-row-options';

// The map library comes along only when somebody opens the map.
const PlaceDialog = lazy(() => import('./PlaceDialog'));

/**
 * One field the content type declares (task 3.2), bound to `fields.<name>`. The server checks
 * every value and requires the required ones when the entry is published or scheduled.
 */
export function CustomField({
    field,
    fields,
    media,
    readOnly,
    type,
    locale,
}: {
    field: ContentFieldData;
    /** Every field of the content type, for the lists that references choose from. */
    fields: readonly ContentFieldData[];
    media: MediaSource | null;
    readOnly: boolean;
    /** The entry's content type and language, for the map of a field. */
    type: string;
    locale: string | undefined;
}) {
    const { t } = useTranslation();
    const name = `fields.${field.name}` as const;
    const common = {
        name,
        label: field.label,
        required: field.required,
        description: field.help ?? undefined,
    };

    switch (field.type) {
        case 'textarea':
            return (
                <FormField {...common}>
                    {({ value, ...rest }) => (
                        <textarea
                            {...rest}
                            rows={4}
                            dir="auto"
                            maxLength={field.max ?? undefined}
                            disabled={readOnly}
                            className={textareaClass}
                            value={typeof value === 'string' ? value : ''}
                        />
                    )}
                </FormField>
            );
        case 'number':
            return (
                <FormField {...common}>
                    {({ value, onChange, onBlur, id, ...aria }) => (
                        <NumberInput
                            id={id}
                            onBlur={onBlur}
                            allowDecimal={field.decimals}
                            disabled={readOnly}
                            value={
                                typeof value === 'number'
                                    ? String(value)
                                    : typeof value === 'string'
                                      ? value
                                      : ''
                            }
                            onValueChange={onChange}
                            aria-invalid={aria['aria-invalid']}
                            aria-describedby={aria['aria-describedby']}
                        />
                    )}
                </FormField>
            );
        case 'boolean':
            return (
                <FormField {...common}>
                    {({ value, onChange, onBlur, name: inputName, id, ...aria }) => (
                        <Checkbox
                            id={id}
                            name={inputName}
                            onBlur={onBlur}
                            disabled={readOnly}
                            checked={value === true}
                            onChange={(event) => onChange(event.target.checked)}
                            aria-invalid={aria['aria-invalid']}
                            aria-describedby={aria['aria-describedby']}
                        />
                    )}
                </FormField>
            );
        case 'select':
            return (
                <FormField {...common}>
                    {({ value, onChange, onBlur, name: inputName, id, ...aria }) => (
                        <Select
                            name={inputName}
                            disabled={readOnly}
                            value={typeof value === 'string' && value !== '' ? value : NONE}
                            onValueChange={(next) => onChange(next === NONE ? null : next)}
                        >
                            <SelectTrigger
                                id={id}
                                onBlur={onBlur}
                                aria-invalid={aria['aria-invalid']}
                                aria-describedby={aria['aria-describedby']}
                            >
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value={NONE}>{t('editor.sidebar.noValue')}</SelectItem>
                                {(field.options ?? []).map((option) => (
                                    <SelectItem key={option.value} value={option.value}>
                                        {option.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    )}
                </FormField>
            );
        case 'reference':
            return <ReferenceField field={field} fields={fields} readOnly={readOnly} />;
        case 'date':
            return (
                <FormField {...common}>
                    {({ value, onChange, id }) => (
                        <JalaliDatePicker
                            id={id}
                            aria-label={field.label}
                            value={dayToInstant(value)}
                            onChange={(next) => onChange(instantToDay(next))}
                        />
                    )}
                </FormField>
            );
        case 'media':
            return (
                <div className="space-y-2">
                    <span className="block text-sm font-medium">
                        {field.label}
                        {field.required && (
                            <span aria-hidden="true" className="ms-1 text-destructive">
                                *
                            </span>
                        )}
                    </span>
                    <ImageIdField
                        name={name}
                        media={media}
                        readOnly={readOnly}
                        anyFile
                        chooseLabel={t('media.upload.choose')}
                        removeLabel={t('editor.rows.removeMedia', { field: field.label })}
                    />
                    {field.help !== null && (
                        <p className="text-xs text-muted-foreground">{field.help}</p>
                    )}
                </div>
            );
        default:
            // text and url
            return (
                <>
                    <LineField field={field} readOnly={readOnly} />
                    {field.map !== null && !readOnly && (
                        <PlaceButton
                            field={field}
                            map={field.map}
                            fields={fields}
                            type={type}
                            locale={locale}
                        />
                    )}
                </>
            );
    }
}

/** Whether a value is filled in but unlike what the field expects. */
function looksWrong(field: ContentFieldData, value: unknown): boolean {
    if (field.pattern === null || typeof value !== 'string' || value.trim() === '') {
        return false;
    }
    return !new RegExp(`^(?:${field.pattern})$`, 'u').test(toLatinDigits(value.trim()));
}

/**
 * One line of text or an address. A value unlike the field's pattern gets a warning once the
 * person leaves the field, not while they type; it is only advice, so saving still works.
 */
function LineField({ field, readOnly }: { field: ContentFieldData; readOnly: boolean }) {
    const { control } = useFormContext<EntryFormValues>();
    const name = `fields.${field.name}` as const;
    const current: unknown = useWatch({ control, name });
    const [typing, setTyping] = useState(false);
    const warningId = useId();
    const warns = !typing && looksWrong(field, current);

    return (
        <div>
            <FormField
                name={name}
                label={field.label}
                required={field.required}
                description={field.help ?? undefined}
            >
                {({ value, onBlur, 'aria-describedby': describedBy, ...rest }) => (
                    <Input
                        {...rest}
                        aria-describedby={
                            warns ? [describedBy, warningId].filter(Boolean).join(' ') : describedBy
                        }
                        dir={field.type === 'url' ? 'ltr' : 'auto'}
                        inputMode={field.type === 'url' ? 'url' : undefined}
                        placeholder={field.type === 'url' ? 'https://' : undefined}
                        maxLength={field.max ?? undefined}
                        disabled={readOnly}
                        value={typeof value === 'string' ? value : ''}
                        onFocus={() => setTyping(true)}
                        onBlur={() => {
                            setTyping(false);
                            onBlur();
                        }}
                    />
                )}
            </FormField>
            {/* Always there, so a screen reader hears the warning when it appears. */}
            <div role="status">
                {warns && (
                    <p
                        id={warningId}
                        className="mt-1.5 flex items-start gap-1.5 text-sm text-warning-foreground"
                    >
                        <TriangleAlert className="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                        {field.warning}
                    </p>
                )}
            </div>
        </div>
    );
}

/** Opens the map that a place is picked on (ADR 0024). */
function PlaceButton(props: {
    field: ContentFieldData;
    map: ContentFieldMapData;
    fields: readonly ContentFieldData[];
    type: string;
    locale: string | undefined;
}) {
    const { t } = useTranslation();
    const [open, setOpen] = useState(false);

    return (
        <>
            <Button variant="outline" className="mt-2 w-full" onClick={() => setOpen(true)}>
                <MapPin className="size-4" aria-hidden="true" />
                {t('editor.place.open')}
            </Button>
            {open && (
                <Suspense fallback={null}>
                    <PlaceDialog {...props} onClose={() => setOpen(false)} />
                </Suspense>
            )}
        </>
    );
}

/** A choice among the rows of one of the entry's lists (ADR 0022). */
function ReferenceField({
    field,
    fields,
    readOnly,
}: {
    field: ContentFieldData;
    fields: readonly ContentFieldData[];
    readOnly: boolean;
}) {
    const { t } = useTranslation();
    const choices = useRowOptions([field], fields)[field.of ?? ''] ?? [];

    return (
        <FormField
            name={`fields.${field.name}`}
            label={field.label}
            required={field.required}
            description={field.help ?? undefined}
        >
            {({ value, onChange, onBlur, name, id, ...aria }) => (
                <Select
                    name={name}
                    disabled={readOnly}
                    value={choices.some((choice) => choice.value === value) ? String(value) : NONE}
                    onValueChange={(next) => onChange(next === NONE ? null : next)}
                >
                    <SelectTrigger
                        id={id}
                        onBlur={onBlur}
                        aria-invalid={aria['aria-invalid']}
                        aria-describedby={aria['aria-describedby']}
                    >
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value={NONE}>{t('editor.sidebar.noValue')}</SelectItem>
                        {choices.map((choice) => (
                            <SelectItem key={choice.value} value={choice.value}>
                                {choice.label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            )}
        </FormField>
    );
}

/**
 * An image kept as a media id: the featured image (`fields.featured_image`), an image field of
 * the content type (`fields.<name>`) or the social sharing image (`seo.og_image_id`). Choosing one needs the media library; without access to it
 * the button says it is not available.
 */
export function ImageIdField({
    name,
    media,
    readOnly,
    anyFile = false,
    chooseLabel,
    removeLabel,
}: {
    name: 'featured_image' | 'seo.og_image_id' | `fields.${string}`;
    media: MediaSource | null;
    readOnly: boolean;
    /** Not only pictures: the field may hold a PDF, for example. */
    anyFile?: boolean;
    chooseLabel: string;
    removeLabel: string;
}) {
    const { t, i18n } = useTranslation();
    const { control } = useFormContext<EntryFormValues>();

    return (
        <Controller
            control={control}
            name={name}
            render={({ field }) => {
                const raw: unknown = field.value;
                const id = typeof raw === 'number' && Number.isInteger(raw) && raw > 0 ? raw : null;
                const thumbnail = id === null ? null : (media?.thumbnail?.(id) ?? null);
                const fileName = id === null ? null : (media?.fileName?.(id) ?? null);
                const choose = async () => {
                    if (media === null) {
                        return;
                    }
                    const [item] = await media.pick({ multiple: false, anyFile });
                    if (item !== undefined) {
                        field.onChange(item.id);
                    }
                };

                if (id !== null) {
                    return (
                        <div className="flex items-center gap-3">
                            {thumbnail !== null ? (
                                <img
                                    src={thumbnail}
                                    alt=""
                                    className="size-16 rounded-md border object-cover"
                                />
                            ) : (
                                <span className="flex size-16 items-center justify-center rounded-md border bg-muted text-xs text-muted-foreground">
                                    {fileName === null ? (
                                        displayDigits(`#${id}`, i18n.language)
                                    ) : (
                                        <FileText className="size-5" aria-hidden="true" />
                                    )}
                                </span>
                            )}
                            {thumbnail === null && fileName !== null && (
                                <span className="min-w-0 flex-1 truncate text-sm" dir="ltr">
                                    {fileName}
                                </span>
                            )}
                            {!readOnly && (
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    aria-label={removeLabel}
                                    onClick={() => field.onChange(null)}
                                >
                                    <X className="size-4" aria-hidden="true" />
                                </Button>
                            )}
                        </div>
                    );
                }

                return (
                    <div className="space-y-2">
                        <Button
                            variant="outline"
                            className="w-full"
                            disabled={media === null || readOnly}
                            onClick={() => void choose()}
                        >
                            <ImageIcon className="size-4" aria-hidden="true" />
                            {chooseLabel}
                        </Button>
                        {media === null && (
                            <p className="text-xs text-muted-foreground">
                                {t('blocks.media.unavailable')}
                            </p>
                        )}
                    </div>
                );
            }}
        />
    );
}
