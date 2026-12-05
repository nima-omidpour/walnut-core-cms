import { displayDigits, formatNumber } from '../../lib/digits';
import { jalaliParts, shiftJalaliMonth } from '../../lib/jalali';

const UNITS = { fa: ['بایت', 'کیلوبایت', 'مگابایت', 'گیگابایت'], en: ['B', 'KB', 'MB', 'GB'] };

/** A file size for display: "۲٫۴ مگابایت" in Persian, "2.4 MB" otherwise. */
export function formatBytes(bytes: number, lang: string): string {
    const units = lang === 'fa' ? UNITS.fa : UNITS.en;
    let value = Math.max(0, bytes);
    let unit = 0;
    while (value >= 1024 && unit < units.length - 1) {
        value /= 1024;
        unit += 1;
    }
    const rounded = unit === 0 ? Math.round(value) : Math.round(value * 10) / 10;
    return `${formatNumber(rounded, lang)} ${units[unit]}`;
}

const FA_MONTHS = [
    'فروردین',
    'اردیبهشت',
    'خرداد',
    'تیر',
    'مرداد',
    'شهریور',
    'مهر',
    'آبان',
    'آذر',
    'دی',
    'بهمن',
    'اسفند',
];

/**
 * The last `count` Jalali months, newest first, as filter values (`1405-09`) with labels
 * ("آذر ۱۴۰۵"). The library's month filter uses the Jalali calendar in every UI language.
 */
export function recentMonths(
    count: number,
    lang: string,
    now: Date = new Date(),
): { value: string; label: string }[] {
    const today = jalaliParts(now);
    return Array.from({ length: count }, (_, i) => {
        const { year, month } = shiftJalaliMonth(today, -i);
        const name = FA_MONTHS[month - 1] ?? String(month);
        return {
            value: `${year}-${String(month).padStart(2, '0')}`,
            label: lang === 'fa' ? `${name} ${displayDigits(year, 'fa')}` : `${year}/${month}`,
        };
    });
}
