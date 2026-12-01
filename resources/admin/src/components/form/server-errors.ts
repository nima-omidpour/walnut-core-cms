import { isAxiosError } from 'axios';
import type { FieldValues, UseFormReturn } from 'react-hook-form';
import type { ApiError } from '../../types/api';

/** The `errors` of a 422 `validation_failed` response, or null for any other failure. */
export function validationErrors(error: unknown): Record<string, string[]> | null {
    if (!isAxiosError<ApiError>(error) || error.response?.status !== 422) {
        return null;
    }
    const errors = error.response.data?.errors;
    return errors !== undefined && typeof errors === 'object' ? errors : null;
}

/** The server's own message for a failed request, if it sent one. */
export function serverMessage(error: unknown): string | null {
    if (!isAxiosError<ApiError>(error)) {
        return null;
    }
    const message = error.response?.data?.message;
    return typeof message === 'string' && message !== '' ? message : null;
}

/**
 * Laravel names nested fields `roles.0` or `address.city`. Find the form field that shows them:
 * the exact name when the form has it, otherwise the nearest parent (`roles.0` shows on `roles`).
 */
export function resolveFieldName(serverField: string, values: FieldValues): string | null {
    const parts = serverField.split('.');
    while (parts.length > 0) {
        const found = lookup(values, parts);
        if (found !== null) {
            // `roles.0` of a list of plain values (checkboxes, a multi-select) shows on `roles`;
            // a list of objects has a field per item, so `items.0.title` stays as it is.
            const isItemOfPlainList = /^\d+$/.test(parts.at(-1) ?? '') && !isContainer(found.value);
            if (!isItemOfPlainList) {
                return parts.join('.');
            }
        }
        parts.pop();
    }
    return null;
}

function isContainer(value: unknown): boolean {
    return typeof value === 'object' && value !== null;
}

function lookup(values: FieldValues, parts: string[]): { value: unknown } | null {
    let current: unknown = values;
    for (const part of parts) {
        if (!isContainer(current) || !(part in (current as object))) {
            return null;
        }
        current = (current as Record<string, unknown>)[part];
    }
    return { value: current };
}

/**
 * Puts a 422 response's field errors onto the form. Errors for fields the form does not have go
 * to the form-level error (`root.server`) so nothing is silently lost. Returns false when the
 * error is not a validation error, so the caller can show a general message instead.
 */
export function applyServerErrors<T extends FieldValues>(
    form: UseFormReturn<T>,
    error: unknown,
): boolean {
    const errors = validationErrors(error);
    if (errors === null) {
        return false;
    }

    const values = form.getValues();
    const unplaced: string[] = [];
    let focused = false;

    for (const [serverField, messages] of Object.entries(errors)) {
        const message = messages[0] ?? '';
        const field = resolveFieldName(serverField, values);
        if (field === null) {
            unplaced.push(message);
            continue;
        }
        // The first field with an error gets focus, like a client-side validation failure.
        form.setError(field as never, { type: 'server', message }, { shouldFocus: !focused });
        focused = true;
    }

    if (unplaced.length > 0) {
        form.setError('root.server', { type: 'server', message: unplaced.join(' ') });
    }
    return true;
}
