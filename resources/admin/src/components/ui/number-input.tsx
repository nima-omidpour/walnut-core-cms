import type { ChangeEvent, InputHTMLAttributes } from 'react';
import { useTranslation } from 'react-i18next';
import { displayDigits, toLatinDigits } from '../../lib/digits';
import { Input } from './input';

/** Keeps digits (and one decimal point when allowed) from text typed in any digit set. */
export function normalizeNumberText(text: string, allowDecimal = false): string {
    const latin = toLatinDigits(text).replace(allowDecimal ? /[^0-9.]/g : /[^0-9]/g, '');
    if (!allowDecimal) {
        return latin;
    }
    const [whole = '', ...rest] = latin.split('.');
    return rest.length === 0 ? whole : `${whole}.${rest.join('')}`;
}

export type NumberInputProps = Omit<
    InputHTMLAttributes<HTMLInputElement>,
    'value' | 'onChange' | 'type' | 'inputMode'
> & {
    /** Always Latin digits, as the API wants them. */
    value: string;
    /** Called with Latin digits, whichever digit set the person typed. */
    onValueChange: (value: string) => void;
    allowDecimal?: boolean;
};

/**
 * A number field for Persian users: it shows Persian digits in the Persian UI, accepts Persian,
 * Arabic-Indic and Latin digits while typing, and hands Latin digits to the form.
 */
export function NumberInput({
    value,
    onValueChange,
    allowDecimal = false,
    ...props
}: NumberInputProps) {
    const { i18n } = useTranslation();

    function handleChange(event: ChangeEvent<HTMLInputElement>) {
        onValueChange(normalizeNumberText(event.target.value, allowDecimal));
    }

    return (
        <Input
            {...props}
            type="text"
            inputMode={allowDecimal ? 'decimal' : 'numeric'}
            value={displayDigits(value, i18n.language)}
            onChange={handleChange}
        />
    );
}
