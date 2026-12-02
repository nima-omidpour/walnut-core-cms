import { useId } from 'react';
import { useTranslation } from 'react-i18next';
import { Input } from '../../components/ui/input';
import { displayDigits } from '../../lib/digits';
import { cn } from '../../lib/utils';
import type { BlockFieldData, BlockTypeData } from '../../types/generated';
import type { FieldError } from './types';

/** A field of a block type by name (the editors read limits and options from it). */
export function fieldOf(definition: BlockTypeData, name: string): BlockFieldData | undefined {
    return definition.fields.find((field) => field.name === name);
}

/** A field's options as strings (choices for enum fields). */
export function optionsOf(definition: BlockTypeData, name: string): string[] {
    return (fieldOf(definition, name)?.options ?? []).map(String);
}

/**
 * A labelled one-line (or several-line) text field with its error under it. The direction
 * follows the text unless set: URLs and code are always left to right.
 */
export function TextField({
    label,
    value,
    onChange,
    error,
    placeholder,
    hint,
    dir = 'auto',
    multiline = false,
    className,
    inputMode,
}: {
    label: string;
    value: string;
    onChange: (value: string) => void;
    error?: FieldError;
    placeholder?: string;
    hint?: string;
    dir?: 'auto' | 'ltr';
    multiline?: boolean;
    className?: string;
    inputMode?: 'url' | 'text';
}) {
    const id = useId();
    const describedBy = [
        hint !== undefined ? `${id}-hint` : '',
        error !== undefined ? `${id}-error` : '',
    ]
        .filter((part) => part !== '')
        .join(' ');
    const common = {
        id,
        dir,
        value,
        placeholder,
        'aria-invalid': error !== undefined,
        'aria-describedby': describedBy === '' ? undefined : describedBy,
    };

    return (
        <div className="space-y-1">
            <label htmlFor={id} className="text-sm text-muted-foreground">
                {label}
            </label>
            {multiline ? (
                <textarea
                    {...common}
                    rows={6}
                    className={cn(
                        'w-full rounded-md border border-input bg-card px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
                        className,
                    )}
                    onChange={(event) => onChange(event.target.value)}
                />
            ) : (
                <Input
                    {...common}
                    inputMode={inputMode}
                    className={className}
                    onChange={(event) => onChange(event.target.value)}
                />
            )}
            {hint !== undefined && (
                <p id={`${id}-hint`} className="text-xs text-muted-foreground">
                    {hint}
                </p>
            )}
            <FieldMessage id={`${id}-error`} error={error} />
        </div>
    );
}

/** A field's problem as a sentence in the interface language, or nothing. */
export function FieldMessage({ id, error }: { id: string; error: FieldError | undefined }) {
    const { t, i18n } = useTranslation();
    if (error === undefined) {
        return null;
    }

    const limit = (value: number | null | undefined) =>
        value === null || value === undefined ? '' : displayDigits(value, i18n.language);

    return (
        <p id={id} className="text-sm text-destructive">
            {t(`blocks.errors.${error.code}`, { max: limit(error.max), min: limit(error.min) })}
        </p>
    );
}

/** A row of toggle buttons for a small set of choices (heading level, button style). */
export function ChoiceGroup<T extends string | number>({
    label,
    options,
    value,
    onChange,
    optionLabel,
}: {
    label: string;
    options: readonly T[];
    value: T;
    onChange: (value: T) => void;
    optionLabel: (option: T) => string;
}) {
    return (
        <div role="group" aria-label={label} className="flex flex-wrap items-center gap-1">
            <span className="me-2 text-sm text-muted-foreground">{label}</span>
            {options.map((option) => (
                <button
                    key={option}
                    type="button"
                    aria-pressed={option === value}
                    onClick={() => onChange(option)}
                    className="h-10 min-w-10 rounded-md border border-input px-3 text-sm aria-pressed:border-primary aria-pressed:bg-primary aria-pressed:text-primary-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                >
                    {optionLabel(option)}
                </button>
            ))}
        </div>
    );
}
