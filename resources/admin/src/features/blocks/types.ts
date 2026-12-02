import type { RichTextMark } from '../../types/generated';

/**
 * The stored block format (ADR 0007). The server defines it; these types describe the JSON the
 * editor loads and saves. Field values follow the block type's fields (BlockTypeData).
 */
export type BlockAttrs = Record<string, unknown>;

export type BlockNode<A extends BlockAttrs = BlockAttrs> = {
    /** 8 to 64 letters, digits, `-` or `_`; unique in the document and stable across saves. */
    id: string;
    /** A registered block type name, such as `heading` or `shop/product-grid`. */
    type: string;
    /** The block type's format version; the server upgrades older blocks before sending them. */
    v: number;
    attrs: A;
    /** Inner blocks, only on container types. */
    children?: BlockNode[];
};

export type LinkAttrs = { href: string; target: '_blank' | null };

export type RichTextMarkNode =
    { type: Exclude<RichTextMark, 'link'> } | { type: 'link'; attrs: LinkAttrs };

/** Rich text is the inline part of a Tiptap document: text nodes with marks, and hard breaks. */
export type RichTextNode =
    { type: 'text'; text: string; marks?: RichTextMarkNode[] } | { type: 'hardBreak' };

export type RichText = RichTextNode[];

/** A problem with one field, as an i18n code under `blocks.errors` plus the limit it broke. */
export type FieldError = {
    code: 'invalid' | 'required' | 'tooLong' | 'tooShort' | 'pattern' | 'unsafeUrl';
    max?: number | null;
    min?: number | null;
};
