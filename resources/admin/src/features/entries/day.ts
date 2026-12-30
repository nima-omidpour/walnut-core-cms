import { DISPLAY_TIME_ZONE } from '../../lib/jalali';

/** `Y-m-d` (how date fields are stored) as an instant inside that day in Tehran. */
export function dayToInstant(value: unknown): string | null {
    return typeof value === 'string' && /^\d{4}-\d{2}-\d{2}$/.test(value)
        ? `${value}T12:00:00Z`
        : null;
}

const dayFormat = new Intl.DateTimeFormat('en-CA', {
    timeZone: DISPLAY_TIME_ZONE,
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
});

/** The Tehran day of an instant, as `Y-m-d`. */
export function instantToDay(value: string | null): string | null {
    return value === null ? null : dayFormat.format(new Date(value));
}
