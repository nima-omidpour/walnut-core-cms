import { displayDigits } from '../../lib/digits';
import { jalaliParts, shiftJalaliMonth } from '../../lib/jalali';

export { formatBytes } from '../../lib/bytes';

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
