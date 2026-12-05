import { beforeAll, describe, expect, it } from 'vitest';
import {
    atTimeOfDay,
    daysInJalaliMonth,
    formatDate,
    formatJalali,
    jalaliMonthGrid,
    jalaliParts,
    jalaliToInstant,
    parseJalaliText,
    shiftJalaliMonth,
    timeOfDay,
    withTimeOfDay,
} from './jalali';

// Results must not depend on the machine's own timezone.
beforeAll(() => {
    process.env.TZ = 'America/Los_Angeles';
});

describe('Jalali conversion', () => {
    it.each([
        ['2024-03-20T12:00:00Z', '1403/01/01'],
        ['2025-03-20T12:00:00Z', '1403/12/30'],
        ['2025-03-21T12:00:00Z', '1404/01/01'],
        ['2026-03-20T12:00:00Z', '1404/12/29'],
        ['2026-03-21T12:00:00Z', '1405/01/01'],
        ['2021-03-20T12:00:00Z', '1399/12/30'],
        ['2021-03-21T12:00:00Z', '1400/01/01'],
        ['2023-03-20T12:00:00Z', '1401/12/29'],
        ['2025-09-23T12:00:00Z', '1404/07/01'],
        ['2025-12-21T12:00:00Z', '1404/09/30'],
    ])('shows %s as %s', (iso, jalali) => {
        expect(formatJalali(iso)).toBe(jalali);
    });

    it('handles the Nowruz boundary in Tehran time', () => {
        // Nowruz 1404 starts at 20:30 UTC (00:00 in Tehran, UTC+03:30).
        expect(formatJalali('2025-03-20T20:29:59Z', { pattern: 'yyyy/MM/dd HH:mm:ss' })).toBe(
            '1403/12/30 23:59:59',
        );
        expect(formatJalali('2025-03-20T20:30:00Z', { pattern: 'yyyy/MM/dd HH:mm:ss' })).toBe(
            '1404/01/01 00:00:00',
        );
    });

    it('gives the UTC instant a Jalali day starts at', () => {
        expect(jalaliToInstant({ year: 1404, month: 1, day: 1 })?.toISOString()).toBe(
            '2025-03-20T20:30:00.000Z',
        );
        expect(jalaliToInstant({ year: 1403, month: 12, day: 30 })?.toISOString()).toBe(
            '2025-03-19T20:30:00.000Z',
        );
    });

    it('round-trips every day across several years, leap days included', () => {
        let day = Date.parse('2019-03-01T12:00:00Z');
        const end = Date.parse('2027-04-01T12:00:00Z');
        while (day < end) {
            const parts = jalaliParts(day);
            const start = jalaliToInstant(parts);
            expect(start).not.toBeNull();
            expect(jalaliParts(start as Date)).toEqual(parts);
            day += 24 * 60 * 60 * 1000;
        }
    });

    it('rejects dates that do not exist', () => {
        expect(jalaliToInstant({ year: 1403, month: 12, day: 30 })).not.toBeNull();
        expect(jalaliToInstant({ year: 1404, month: 12, day: 30 })).toBeNull();
        expect(jalaliToInstant({ year: 1404, month: 13, day: 1 })).toBeNull();
        expect(jalaliToInstant({ year: 1404, month: 0, day: 1 })).toBeNull();
        expect(jalaliToInstant({ year: 1404, month: 7, day: 31 })).toBeNull();
        expect(jalaliToInstant({ year: 1404, month: 2, day: 32 })).toBeNull();
    });

    it('knows month lengths, including Esfand in leap and common years', () => {
        expect(daysInJalaliMonth(1404, 1)).toBe(31);
        expect(daysInJalaliMonth(1404, 6)).toBe(31);
        expect(daysInJalaliMonth(1404, 7)).toBe(30);
        expect(daysInJalaliMonth(1403, 12)).toBe(30);
        expect(daysInJalaliMonth(1404, 12)).toBe(29);
    });
});

describe('typed Jalali dates', () => {
    it('reads Latin, Persian and Arabic-Indic digits', () => {
        const expected = '2025-03-20T20:30:00.000Z';
        expect(parseJalaliText('1404/01/01')?.toISOString()).toBe(expected);
        expect(parseJalaliText('۱۴۰۴/۰۱/۰۱')?.toISOString()).toBe(expected);
        expect(parseJalaliText('١٤٠٤/١/١')?.toISOString()).toBe(expected);
        expect(parseJalaliText(' 1404-1-1 ')?.toISOString()).toBe(expected);
    });

    it.each([
        '',
        'abc',
        '1404/13/01',
        '1404/12/30',
        '1404/7/31',
        '04/01/01',
        '1404/01',
        '1404/01/01/02',
    ])('rejects "%s"', (text) => {
        expect(parseJalaliText(text)).toBeNull();
    });
});

describe('display in the UI language', () => {
    it('shows Jalali with Persian digits for Persian', () => {
        expect(formatDate('2025-03-20T20:30:00Z', 'fa')).toBe('۱۴۰۴/۰۱/۰۱');
        expect(formatDate('2025-03-20T20:30:00Z', 'fa', { withTime: true })).toBe(
            '۱۴۰۴/۰۱/۰۱ ۰۰:۰۰',
        );
    });

    it('shows the Gregorian date in Tehran time for other languages', () => {
        expect(formatDate('2025-03-20T20:30:00Z', 'en')).toBe('2025-03-21');
        expect(formatDate('2025-03-20T20:30:00Z', 'en', { withTime: true })).toBe(
            '2025-03-21 00:00',
        );
    });

    it('can use another timezone', () => {
        expect(formatDate('2025-03-20T20:30:00Z', 'en', { timeZone: 'UTC' })).toBe('2025-03-20');
    });
});

describe('calendar grid', () => {
    it('starts weeks on Saturday', () => {
        // 1 Farvardin 1404 was a Friday: six empty cells, then day 1.
        const grid = jalaliMonthGrid(1404, 1);
        expect(grid[0]).toEqual([null, null, null, null, null, null, 1]);
        expect(grid.every((week) => week.length === 7)).toBe(true);
        expect(grid.flat().filter((day) => day !== null)).toHaveLength(31);
    });

    it('puts 1 Mehr 1404 (a Tuesday) in the fourth column', () => {
        // Saturday, Sunday and Monday come first, so three empty cells.
        expect(jalaliMonthGrid(1404, 7)[0]).toEqual([null, null, null, 1, 2, 3, 4]);
    });

    it('has 30 days in Esfand 1403 and 29 in Esfand 1404', () => {
        expect(jalaliMonthGrid(1403, 12).flat().filter(Boolean)).toHaveLength(30);
        expect(jalaliMonthGrid(1404, 12).flat().filter(Boolean)).toHaveLength(29);
    });

    it('moves between months across year ends', () => {
        expect(shiftJalaliMonth({ year: 1404, month: 12 }, 1)).toEqual({ year: 1405, month: 1 });
        expect(shiftJalaliMonth({ year: 1404, month: 1 }, -1)).toEqual({ year: 1403, month: 12 });
        expect(shiftJalaliMonth({ year: 1404, month: 6 }, 18)).toEqual({ year: 1405, month: 12 });
        expect(shiftJalaliMonth({ year: 1404, month: 6 }, 19)).toEqual({ year: 1406, month: 1 });
    });
});

describe('keeping the time of day', () => {
    it('keeps the time of the previous value when the day changes', () => {
        const newDay = jalaliToInstant({ year: 1404, month: 1, day: 5 }) as Date;
        // 13:30 Tehran on 1 Farvardin 1404.
        const previous = new Date('2025-03-21T10:00:00Z');

        expect(withTimeOfDay(newDay, previous).toISOString()).toBe('2025-03-25T10:00:00.000Z');
    });

    it('uses the start of the day when there was no value', () => {
        const newDay = jalaliToInstant({ year: 1404, month: 1, day: 5 }) as Date;

        expect(withTimeOfDay(newDay, null).toISOString()).toBe('2025-03-24T20:30:00.000Z');
    });
});

describe('time of day in Tehran', () => {
    it('shows the Tehran time of a UTC instant', () => {
        expect(timeOfDay('2025-08-01T06:00:00Z')).toBe('09:30');
        expect(timeOfDay('2025-08-01T20:45:00Z')).toBe('00:15');
    });

    it('sets a typed time (any digits) on the same Tehran day, as UTC', () => {
        const day = new Date('2025-08-01T06:00:00Z');
        expect(atTimeOfDay(day, '۱۸:۰۵')?.toISOString()).toBe('2025-08-01T14:35:00.000Z');
        expect(atTimeOfDay(day, '00:00')?.toISOString()).toBe('2025-07-31T20:30:00.000Z');
    });

    it('refuses text that is not a time', () => {
        const day = new Date('2025-08-01T06:00:00Z');
        expect(atTimeOfDay(day, '24:00')).toBeNull();
        expect(atTimeOfDay(day, '09:60')).toBeNull();
        expect(atTimeOfDay(day, 'nine')).toBeNull();
    });
});
