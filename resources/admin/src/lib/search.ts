import { toLatinDigits } from './digits';

/**
 * Matching that ignores case, digit sets, the zero-width non-joiner and Arabic letter forms,
 * so "کاربر", "كاربر" and "کار بر" all find "کاربران".
 */
export function normalizeSearch(text: string): string {
    return toLatinDigits(text)
        .toLowerCase()
        .replace(/[‌\s]+/g, '')
        .replaceAll('ي', 'ی')
        .replaceAll('ك', 'ک');
}
