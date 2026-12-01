import { describe, expect, it } from 'vitest';
import { displayDigits, formatNumber, toLatinDigits, toPersianDigits } from './digits';

describe('digits', () => {
    it('shows Latin digits as Persian digits', () => {
        expect(toPersianDigits('1404/05/12 - 0912')).toBe('۱۴۰۴/۰۵/۱۲ - ۰۹۱۲');
        expect(toPersianDigits(1234567)).toBe('۱۲۳۴۵۶۷');
        expect(toPersianDigits('abc')).toBe('abc');
    });

    it('reads Persian, Arabic-Indic and Latin digits as Latin', () => {
        expect(toLatinDigits('۱۴۰۴/۰۵/۱۲')).toBe('1404/05/12');
        expect(toLatinDigits('٠٩١٢')).toBe('0912');
        expect(toLatinDigits('12۳٤')).toBe('1234');
        expect(toLatinDigits('۱٬۲۳۴٫۵')).toBe('1,234.5');
        expect(toLatinDigits('no digits')).toBe('no digits');
    });

    it('round-trips', () => {
        expect(toLatinDigits(toPersianDigits('0123456789'))).toBe('0123456789');
    });

    it('shows Persian digits only for the Persian UI', () => {
        expect(displayDigits('1404', 'fa')).toBe('۱۴۰۴');
        expect(displayDigits(25, 'fa')).toBe('۲۵');
        expect(displayDigits('1404', 'en')).toBe('1404');
    });

    it('formats numbers for the UI language', () => {
        expect(formatNumber(1234567, 'fa')).toBe('۱٬۲۳۴٬۵۶۷');
        expect(formatNumber(1234567, 'en')).toBe('1,234,567');
    });
});
