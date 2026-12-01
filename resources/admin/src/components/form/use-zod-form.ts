import { zodResolver } from '@hookform/resolvers/zod';
import { useForm, type FieldValues, type UseFormProps, type UseFormReturn } from 'react-hook-form';
import type { z } from 'zod';

/**
 * React Hook Form validated by a Zod schema. Values going in are the schema's input type and
 * values reaching `onSubmit` are its output type (after transforms and defaults).
 */
export function useZodForm<S extends z.ZodType<FieldValues, FieldValues>>(
    schema: S,
    options: Omit<UseFormProps<z.input<S>, unknown, z.output<S>>, 'resolver'> = {},
): UseFormReturn<z.input<S>, unknown, z.output<S>> {
    return useForm<z.input<S>, unknown, z.output<S>>({
        mode: 'onBlur',
        ...options,
        resolver: zodResolver(schema),
    });
}
