import { FormField, type FormFieldProps } from '../../components/form/FormField';

/** A few lines of text. */
export function TextareaField({
    rows = 4,
    dir,
    ...props
}: Omit<FormFieldProps, 'children'> & { rows?: number; dir?: 'ltr' | 'rtl' }) {
    return (
        <FormField {...props}>
            {({ value, ...field }) => (
                <textarea
                    {...field}
                    rows={rows}
                    dir={dir}
                    value={typeof value === 'string' ? value : ''}
                    className="w-full rounded-lg border border-input bg-card px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring aria-invalid:border-destructive"
                />
            )}
        </FormField>
    );
}
