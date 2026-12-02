import type { JSONContent } from '@tiptap/core';
import type { RichText, RichTextMarkNode, RichTextNode } from './types';

const SIMPLE_MARKS = new Set(['bold', 'italic', 'underline', 'strike', 'code']);

/** Stored rich text as a one-paragraph Tiptap document, for the editor. */
export function toTiptapDoc(value: RichText): JSONContent {
    const content: JSONContent[] = value.map((node) =>
        node.type === 'hardBreak'
            ? { type: 'hardBreak' }
            : {
                  type: 'text',
                  text: node.text,
                  ...(node.marks !== undefined && node.marks.length > 0
                      ? { marks: node.marks.map((mark) => ({ ...mark })) }
                      : {}),
              },
    );

    return {
        type: 'doc',
        content: [content.length > 0 ? { type: 'paragraph', content } : { type: 'paragraph' }],
    };
}

/**
 * The editor's document as stored rich text. Only what the server accepts is kept: link marks
 * lose Tiptap's extra attributes (`rel`, `class`) and any target but `_blank`; several
 * paragraphs (pasted text) are joined with hard breaks.
 */
export function fromTiptapDoc(doc: JSONContent): RichText {
    const result: RichText = [];

    (doc.content ?? []).forEach((paragraph, index) => {
        if (index > 0) {
            result.push({ type: 'hardBreak' });
        }
        for (const node of paragraph.content ?? []) {
            if (node.type === 'hardBreak') {
                result.push({ type: 'hardBreak' });
            } else if (node.type === 'text' && typeof node.text === 'string' && node.text !== '') {
                const marks = (node.marks ?? []).flatMap(toMark);
                result.push(
                    marks.length > 0
                        ? { type: 'text', text: node.text, marks }
                        : { type: 'text', text: node.text },
                );
            }
        }
    });

    return result;
}

function toMark(mark: { type: string; attrs?: Record<string, unknown> }): RichTextMarkNode[] {
    if (SIMPLE_MARKS.has(mark.type)) {
        return [{ type: mark.type } as RichTextMarkNode];
    }
    if (mark.type === 'link' && typeof mark.attrs?.href === 'string') {
        return [
            {
                type: 'link',
                attrs: {
                    href: mark.attrs.href,
                    target: mark.attrs.target === '_blank' ? '_blank' : null,
                },
            },
        ];
    }

    return [];
}

/** The text without formatting; a hard break becomes a line break. */
export function plainText(value: readonly RichTextNode[]): string {
    return value.map((node) => (node.type === 'hardBreak' ? '\n' : node.text)).join('');
}
