// Persian (۰-۹) and Arabic-Indic (٠-٩) digits. The API and the database always hold Latin digits;
// Persian digits are only for what people read, and typed input accepts either set.

const PERSIAN = '۰۱۲۳۴۵۶۷۸۹';
const ARABIC = '٠١٢٣٤٥٦٧٨٩';

/** Latin digits to Persian digits (separators are left alone). */
export function toPersianDigits(value: string | number): string {
    return String(value).replace(/[0-9]/g, (digit) => PERSIAN[Number(digit)] ?? digit);
}

/** Persian and Arabic-Indic digits, and their decimal and thousands separators, to Latin. */
export function toLatinDigits(value: string): string {
    return value
        .replace(/[۰-۹]/g, (digit) => String(PERSIAN.indexOf(digit)))
        .replace(/[٠-٩]/g, (digit) => String(ARABIC.indexOf(digit)))
        .replaceAll('٫', '.')
        .replaceAll('٬', ',')
        .replaceAll('،', ',');
}

/** Digits as they should be shown for a UI language: Persian digits for Persian, Latin otherwise. */
export function displayDigits(value: string | number, lang: string): string {
    return lang === 'fa' ? toPersianDigits(value) : String(value);
}

/** A number for display: Persian digits and separators in Persian, ordinary ones otherwise. */
export function formatNumber(value: number, lang: string): string {
    return new Intl.NumberFormat(lang === 'fa' ? 'fa-IR' : 'en-US').format(value);
}
