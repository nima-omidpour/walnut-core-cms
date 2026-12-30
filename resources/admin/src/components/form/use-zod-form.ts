import { zodResolver } from '@hookform/resolvers/zod';
import { useForm, type FieldValues, type UseFormProps, type UseFormReturn } from 'react-hook-form';
import { z } from 'zod';
import i18n from '../../i18n';

/**
 * Zod's built-in messages follow the UI language (schemas can still give their own). `jitless`:
 * the admin's CSP forbids `eval`, so Zod must not even try its `new Function` fast path, which
 * would only log a CSP violation before falling back (docs/07, task 2.5). An empty required text
 * is "too small" to Zod, which means nothing to an editor, so it gets a message of our own.
 */
function applyZodLocale(language: string): void {
    z.config({
        ...(language === 'fa' ? z.locales.fa() : z.locales.en()),
        customError: (issue) =>
            issue.code === 'too_small' && issue.origin === 'string' && issue.minimum === 1
                ? i18n.t('blocks.errors.required')
                : undefined,
        jitless: true,
    });
}

applyZodLocale(i18n.language);
i18n.on('languageChanged', applyZodLocale);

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
