import { useTranslation } from 'react-i18next';
import { displayDigits } from '../../lib/digits';
import type { FieldError } from './types';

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
