import { formatNumber } from './digits';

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
