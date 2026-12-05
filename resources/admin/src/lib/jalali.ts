import { tz } from '@date-fns/tz';
import { format, getDay, getDaysInMonth, isValid, parse } from 'date-fns-jalali';
import { displayDigits, toLatinDigits, toPersianDigits } from './digits';

/**
 * Timestamps are UTC everywhere (API, database). The Jalali calendar and the display timezone
 * only matter when a date is shown or typed. Iran has been on a fixed UTC+03:30 since 2022.
 */
export const DISPLAY_TIME_ZONE = 'Asia/Tehran';

export type JalaliParts = { year: number; month: number; day: number };

type ZoneOptions = { timeZone?: string };

function toDate(value: Date | string | number): Date {
    return value instanceof Date ? value : new Date(value);
}

/** A UTC instant as a Jalali date, in the display timezone. */
export function jalaliParts(
    value: Date | string | number,
    { timeZone = DISPLAY_TIME_ZONE }: ZoneOptions = {},
): JalaliParts {
    const [year, month, day] = format(toDate(value), 'yyyy/M/d', { in: tz(timeZone) })
        .split('/')
        .map(Number);
    return { year: year ?? 0, month: month ?? 0, day: day ?? 0 };
}

/**
 * The UTC instant at which a Jalali day starts in the display timezone, or null when the date
 * does not exist (month 13, 31 Mehr, 30 Esfand in a common year).
 */
export function jalaliToInstant(
    { year, month, day }: JalaliParts,
    { timeZone = DISPLAY_TIME_ZONE }: ZoneOptions = {},
): Date | null {
    if (
        ![year, month, day].every(Number.isInteger) ||
        year < 1 ||
        month < 1 ||
        month > 12 ||
        day < 1 ||
        day > 31
    ) {
        return null;
    }
    const parsed = parse(`${year}/${month}/${day}`, 'yyyy/M/d', new Date(0), { in: tz(timeZone) });
    if (!isValid(parsed)) {
        return null;
    }
    const instant = new Date(parsed.getTime());
    // The parser rolls an impossible day over to the next month; accept only what reads back the same.
    const back = jalaliParts(instant, { timeZone });
    return back.year === year && back.month === month && back.day === day ? instant : null;
}

/**
 * Reads a typed Jalali date such as `1404/01/01` or `۱۴۰۴/۱/۱` (Persian, Arabic-Indic or Latin
 * digits, `/` or `-` between the parts) as a UTC instant. Returns null when it is not a real date.
 */
export function parseJalaliText(text: string, options: ZoneOptions = {}): Date | null {
    const match = /^(\d{4})[/-](\d{1,2})[/-](\d{1,2})$/.exec(toLatinDigits(text).trim());
    if (match === null) {
        return null;
    }
    return jalaliToInstant(
        { year: Number(match[1]), month: Number(match[2]), day: Number(match[3]) },
        options,
    );
}

/** Formats an instant as a Jalali date (`yyyy/MM/dd` by default) in the display timezone. */
export function formatJalali(
    value: Date | string | number,
    {
        pattern = 'yyyy/MM/dd',
        timeZone = DISPLAY_TIME_ZONE,
        persianDigits = false,
    }: ZoneOptions & { pattern?: string; persianDigits?: boolean } = {},
): string {
    const text = format(toDate(value), pattern, { in: tz(timeZone) });
    return persianDigits ? toPersianDigits(text) : text;
}

/**
 * A date for display in the UI language: Jalali with Persian digits for Persian, Gregorian
 * (`2025-03-21`) with Latin digits for other languages. `withTime` adds `HH:mm`.
 */
export function formatDate(
    value: Date | string | number,
    lang: string,
    { withTime = false, timeZone = DISPLAY_TIME_ZONE }: ZoneOptions & { withTime?: boolean } = {},
): string {
    const time = withTime ? ' HH:mm' : '';
    if (lang === 'fa') {
        return formatJalali(value, { pattern: `yyyy/MM/dd${time}`, timeZone, persianDigits: true });
    }
    // date-fns-jalali formats the Jalali calendar only, so Gregorian goes through Intl.
    const date = toDate(value);
    const day = new Intl.DateTimeFormat('en-CA', {
        timeZone,
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
    }).format(date);
    if (!withTime) {
        return day;
    }
    const clock = new Intl.DateTimeFormat('en-GB', {
        timeZone,
        hour: '2-digit',
        minute: '2-digit',
        hourCycle: 'h23',
    }).format(date);
    return `${day} ${clock}`;
}

/** Number of days in a Jalali month (29 or 30 for Esfand depending on the leap year). */
export function daysInJalaliMonth(year: number, month: number, options: ZoneOptions = {}): number {
    const first = jalaliToInstant({ year, month, day: 1 }, options);
    return first === null
        ? 0
        : getDaysInMonth(first, { in: tz(options.timeZone ?? DISPLAY_TIME_ZONE) });
}

/**
 * Weeks of a Jalali month for a calendar grid, Saturday first (the Iranian week). Days outside
 * the month are null.
 */
export function jalaliMonthGrid(
    year: number,
    month: number,
    options: ZoneOptions = {},
): (number | null)[][] {
    const first = jalaliToInstant({ year, month, day: 1 }, options);
    if (first === null) {
        return [];
    }
    const offset = (getDay(first, { in: tz(options.timeZone ?? DISPLAY_TIME_ZONE) }) + 1) % 7;
    const days = daysInJalaliMonth(year, month, options);
    const cells: (number | null)[] = [
        ...Array<null>(offset).fill(null),
        ...Array.from({ length: days }, (_, i) => i + 1),
    ];
    while (cells.length % 7 !== 0) {
        cells.push(null);
    }
    return Array.from({ length: cells.length / 7 }, (_, week) =>
        cells.slice(week * 7, week * 7 + 7),
    );
}

/** Moves a Jalali (year, month) by a number of months. */
export function shiftJalaliMonth(
    { year, month }: { year: number; month: number },
    by: number,
): { year: number; month: number } {
    const index = year * 12 + (month - 1) + by;
    return { year: Math.floor(index / 12), month: (index % 12) + 1 };
}

/**
 * The instant for a picked Jalali day: that day's start in the display timezone, keeping the
 * time of day of `previous` (so changing the date of a 14:30 post keeps it at 14:30).
 */
export function withTimeOfDay(day: Date, previous: Date | null, options: ZoneOptions = {}): Date {
    if (previous === null) {
        return day;
    }
    const startOfPreviousDay = jalaliToInstant(jalaliParts(previous, options), options);
    return startOfPreviousDay === null
        ? day
        : new Date(day.getTime() + (previous.getTime() - startOfPreviousDay.getTime()));
}

/** The time of day of an instant in the display timezone, as `HH:mm` with Latin digits. */
export function timeOfDay(value: Date | string | number, options: ZoneOptions = {}): string {
    return formatJalali(value, { pattern: 'HH:mm', timeZone: options.timeZone });
}

/**
 * The instant on the same day as `day` (in the display timezone) at the typed time `HH:mm`
 * (any digit set). Null when the text is not a time of day.
 */
export function atTimeOfDay(day: Date, time: string, options: ZoneOptions = {}): Date | null {
    const match = /^(\d{1,2}):(\d{2})$/.exec(toLatinDigits(time).trim());
    if (match === null) {
        return null;
    }
    const hours = Number(match[1]);
    const minutes = Number(match[2]);
    if (hours > 23 || minutes > 59) {
        return null;
    }
    const start = jalaliToInstant(jalaliParts(day, options), options);
    return start === null ? null : new Date(start.getTime() + (hours * 60 + minutes) * 60_000);
}

export { displayDigits };
