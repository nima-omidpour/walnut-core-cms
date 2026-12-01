import type { FormEvent, ReactNode } from 'react';
import {
    FormProvider,
    useFormContext,
    useFormState,
    type FieldValues,
    type UseFormReturn,
} from 'react-hook-form';
import { useTranslation } from 'react-i18next';
import { cn } from '../../lib/utils';
import { Button, type ButtonProps } from '../ui/button';
import { applyServerErrors, serverMessage } from './server-errors';

export type FormProps<TIn extends FieldValues, TOut> = {
    form: UseFormReturn<TIn, unknown, TOut>;
    /** Throw (or reject) to report a failed save; a 422 puts its errors on the matching fields. */
    onSubmit: (values: TOut) => void | Promise<void>;
    children: ReactNode;
    className?: string;
};

/**
 * A form with Zod validation, server error mapping and a form-level error message. Fields inside
 * it use FormField; the submit button uses SubmitButton.
 */
export function Form<TIn extends FieldValues, TOut>({
    form,
    onSubmit,
    children,
    className,
}: FormProps<TIn, TOut>) {
    const { t } = useTranslation();
    const rootError = form.formState.errors.root?.server?.message;

    const submit = form.handleSubmit(async (values) => {
        form.clearErrors('root');
        try {
            await onSubmit(values);
        } catch (error) {
            // 422: errors land on the fields. Anything else: show the server's message, or a general one.
            if (!applyServerErrors(form as unknown as UseFormReturn<FieldValues>, error)) {
                form.setError('root.server', {
                    type: 'server',
                    message: serverMessage(error) ?? t('form.unexpected'),
                });
            }
        }
    });

    return (
        <FormProvider {...(form as unknown as UseFormReturn<FieldValues>)}>
            <form
                noValidate
                className={cn('space-y-4', className)}
                onSubmit={(event: FormEvent<HTMLFormElement>) => void submit(event)}
            >
                {rootError !== undefined && (
                    <p
                        role="alert"
                        className="rounded-md border border-destructive/50 p-3 text-sm text-destructive"
                    >
                        {rootError}
                    </p>
                )}
                {children}
            </form>
        </FormProvider>
    );
}

/** Submit button that is disabled, and marked busy, while the form is submitting. */
export function SubmitButton({ children, disabled, ...props }: Omit<ButtonProps, 'type'>) {
    const { control } = useFormContext();
    const { isSubmitting } = useFormState({ control });

    return (
        <Button
            {...props}
            type="submit"
            disabled={disabled === true || isSubmitting}
            aria-busy={isSubmitting}
        >
            {children}
        </Button>
    );
}
