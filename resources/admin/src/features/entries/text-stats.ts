/** Words a reader gets through in a minute, for the reading time under the content. */
export const WORDS_PER_MINUTE = 200;

/**
 * Every piece of visible text in the blocks: rich text nodes (`{ type: 'text', text }`) and
 * plain string attributes such as a button label, nested blocks included. Ids, types, URLs
 * and other settings are not text a reader sees.
 */
function collectText(value: unknown, into: string[], key: string | null = null): void {
    if (typeof value === 'string') {
        if (key !== null && TEXT_KEYS.has(key)) {
            into.push(value);
        }
        return;
    }
    if (Array.isArray(value)) {
        value.forEach((item) => collectText(item, into, key));
        return;
    }
    if (typeof value === 'object' && value !== null) {
        for (const [name, item] of Object.entries(value)) {
            collectText(item, into, name);
        }
    }
}

const TEXT_KEYS = new Set([
    'text',
    'label',
    'title',
    'caption',
    'question',
    'answer',
    'citation',
    'description',
]);

/** Words in the blocks. A zero-width non-joiner (کتاب‌ها) joins, so it is one word. */
export function wordCount(blocks: unknown[]): number {
    const text: string[] = [];
    collectText(blocks, text);
    return text
        .join(' ')
        .split(/\s+/u)
        .filter((word) => /[\p{L}\p{N}]/u.test(word)).length;
}

/** Whole minutes to read, at least one when there is any text. */
export function readingMinutes(words: number): number {
    return words === 0 ? 0 : Math.max(1, Math.ceil(words / WORDS_PER_MINUTE));
}
