import { useId, type ReactNode, type Ref } from 'react';
import {
    Controller,
    useFormContext,
    type ControllerRenderProps,
    type FieldValues,
} from 'react-hook-form';
import { useTranslation } from 'react-i18next';
import { displayDigits } from '../../lib/digits';
import { cn } from '../../lib/utils';
import { Checkbox } from '../ui/checkbox';
import { Input, type InputProps } from '../ui/input';
import { JalaliDatePicker } from '../ui/jalali-date-picker';
import { NumberInput } from '../ui/number-input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '../ui/select';

export type FieldRenderProps = Omit<ControllerRenderProps<FieldValues, string>, 'ref'> & {
    id: string;
    ref: Ref<never>;
    'aria-invalid': boolean;
    'aria-describedby': string | undefined;
};

export type FormFieldProps = {
    name: string;
    label: string;
    description?: string;
    required?: boolean;
    className?: string;
    /** Render the control with the props it needs (id, value, onChange, aria-*). */
    children: (field: FieldRenderProps) => ReactNode;
};

/**
 * A labelled field wired to React Hook Form: the label points at the control, and the error
 * (from Zod or from the server) is announced and linked with aria-describedby.
 */
export function FormField({
    name,
    label,
    description,
    required = false,
    className,
    children,
}: FormFieldProps) {
    const { control } = useFormContext();
    // Messages from the server carry Latin digits (":min" = 12); show them as the UI language does.
    const { i18n } = useTranslation();
    const id = useId();
    const descriptionId = `${id}-description`;
    const errorId = `${id}-error`;

    return (
        <Controller
            control={control}
            name={name}
            render={({ field, fieldState }) => {
                const message = fieldState.error?.message;
                const describedBy =
                    [
                        description !== undefined ? descriptionId : null,
                        message !== undefined ? errorId : null,
                    ]
                        .filter((value): value is string => value !== null)
                        .join(' ') || undefined;

                return (
                    <div className={cn('space-y-1.5', className)}>
                        <label htmlFor={id} className="block text-sm font-medium">
                            {label}
                            {required && (
                                <span aria-hidden="true" className="ms-1 text-destructive">
                                    *
                                </span>
                            )}
                        </label>
                        {children({
                            ...field,
                            id,
                            'aria-invalid': fieldState.invalid,
                            'aria-describedby': describedBy,
                        })}
                        {description !== undefined && (
                            <p id={descriptionId} className="text-xs text-muted-foreground">
                                {description}
                            </p>
                        )}
                        {message !== undefined && (
                            <p id={errorId} role="alert" className="text-sm text-destructive">
                                {displayDigits(message, i18n.language)}
                            </p>
                        )}
                    </div>
                );
            }}
        />
    );
}

type BaseFieldProps = Omit<FormFieldProps, 'children'>;

/** A text, email, password... input. */
export function InputField({
    type = 'text',
    ...props
}: BaseFieldProps & { type?: InputProps['type']; autoComplete?: string; dir?: 'ltr' | 'rtl' }) {
    const { autoComplete, dir, ...field } = props;
    return (
        <FormField {...field}>
            {({ value, ...rest }) => (
                <Input
                    {...rest}
                    type={type}
                    autoComplete={autoComplete}
                    dir={dir}
                    value={typeof value === 'string' ? value : ''}
                    required={props.required}
                />
            )}
        </FormField>
    );
}

/** A number field: Persian digits shown, any digit set accepted, Latin digits stored. */
export function NumberField({
    allowDecimal = false,
    ...props
}: BaseFieldProps & { allowDecimal?: boolean }) {
    return (
        <FormField {...props}>
            {({ value, onChange, onBlur, name, id, ...aria }) => (
                <NumberInput
                    id={id}
                    name={name}
                    onBlur={onBlur}
                    allowDecimal={allowDecimal}
                    value={typeof value === 'string' ? value : ''}
                    onValueChange={onChange}
                    {...aria}
                />
            )}
        </FormField>
    );
}

/** A Jalali date field whose value is a UTC ISO string or null. */
export function DateField(props: BaseFieldProps) {
    return (
        <FormField {...props}>
            {({ value, onChange, id }) => (
                <JalaliDatePicker
                    id={id}
                    aria-label={props.label}
                    value={typeof value === 'string' && value !== '' ? value : null}
                    onChange={onChange}
                />
            )}
        </FormField>
    );
}

/** A select over a fixed list of options. */
export function SelectField({
    options,
    placeholder,
    ...props
}: BaseFieldProps & { options: { value: string; label: string }[]; placeholder?: string }) {
    return (
        <FormField {...props}>
            {({ value, onChange, onBlur, name, id, ...aria }) => (
                <Select
                    name={name}
                    value={typeof value === 'string' ? value : ''}
                    onValueChange={onChange}
                >
                    <SelectTrigger id={id} onBlur={onBlur} {...aria}>
                        <SelectValue placeholder={placeholder} />
                    </SelectTrigger>
                    <SelectContent>
                        {options.map((option) => (
                            <SelectItem key={option.value} value={option.value}>
                                {option.label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            )}
        </FormField>
    );
}

/** A single yes/no checkbox. */
export function CheckboxField(props: BaseFieldProps) {
    return (
        <FormField {...props}>
            {({ value, onChange, onBlur, name, id, ...aria }) => (
                <Checkbox
                    id={id}
                    name={name}
                    onBlur={onBlur}
                    checked={value === true}
                    onChange={(event) => onChange(event.target.checked)}
                    {...aria}
                />
            )}
        </FormField>
    );
}
