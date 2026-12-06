import { plainText } from './rich-text';
import type { RichText } from './types';

/** A rich text value, as opposed to the other lists a block field can hold. */
function isRichText(value: unknown): value is RichText {
    return (
        Array.isArray(value) &&
        value.length > 0 &&
        value.every(
            (node) =>
                typeof node === 'object' &&
                node !== null &&
                ((node as { type?: unknown }).type === 'hardBreak' ||
                    ((node as { type?: unknown }).type === 'text' &&
                        typeof (node as { text?: unknown }).text === 'string')),
        )
    );
}

/**
 * The text of a list of blocks, for a short preview: the rich text fields of every block, at any depth, in order.
 */
export function plainTextOfBlocks(blocks: readonly unknown[], limit = 160): string {
    const parts: string[] = [];

    const visit = (value: unknown) => {
        if (parts.join(' ').length >= limit || typeof value !== 'object' || value === null) {
            return;
        }
        const block = value as { attrs?: unknown; children?: unknown };
        if (typeof block.attrs === 'object' && block.attrs !== null) {
            for (const attr of Object.values(block.attrs)) {
                if (isRichText(attr)) {
                    const text = plainText(attr);
                    if (text !== '') {
                        parts.push(text);
                    }
                }
            }
        }
        if (Array.isArray(block.children)) {
            block.children.forEach(visit);
        }
    };
    blocks.forEach(visit);

    return parts.join(' ').trim().slice(0, limit);
}
