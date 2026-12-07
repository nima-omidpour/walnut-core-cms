import { z } from 'zod';
import { isSafeUrl } from '../../lib/safe-url';
import type { BlockFieldData, BlockTypeData } from '../../types/generated';
import type { BlockRegistry } from './registry';
import type { BlockAttrs, BlockNode, FieldError, RichText } from './types';

/**
 * Client-side checks built from the server's block definitions (GET /blocks), so the editor
 * flags a problem before saving. They mirror App\Core\Content\Blocks\Field; the server checks
 * everything again and its answer wins.
 */

export const BLOCK_ID_PATTERN = /^[A-Za-z0-9_-]{8,64}$/;
export const MAX_RICH_TEXT_NODES = 1000;

type ErrorCode = FieldError['code'];
const CODES: readonly ErrorCode[] = [
    'invalid',
    'required',
    'tooLong',
    'tooShort',
    'pattern',
    'unsafeUrl',
];

// eslint-disable-next-line no-control-regex
const ONE_LINE_CONTROL = /[\u0000-\u001F\u007F]/;
// eslint-disable-next-line no-control-regex
const MULTI_LINE_CONTROL = /[\u0000-\u0008\u000B\u000C\u000E-\u001F\u007F]/;
// eslint-disable-next-line no-control-regex
const RICH_TEXT_CONTROL = /[\u0000-\u0008\u000A-\u001F\u007F]/;

const characters = (text: string): number => [...text].length;

function richTextLength(value: RichText): number {
    return value.reduce(
        (sum, node) => sum + (node.type === 'hardBreak' ? 1 : characters(node.text)),
        0,
    );
}

function stringSchema(field: BlockFieldData, control: RegExp): z.ZodType<string> {
    const pattern = field.pattern === null ? null : new RegExp(`^(?:${field.pattern})$`, 'u');

    return z
        .string({ error: 'invalid' })
        .refine((value) => !control.test(value), { error: 'invalid' })
        .refine((value) => field.max === null || characters(value) <= field.max, {
            error: 'tooLong',
        })
        .refine((value) => field.min === null || value === '' || characters(value) >= field.min, {
            error: 'tooShort',
        })
        .refine((value) => pattern === null || value === '' || pattern.test(value), {
            error: 'pattern',
        });
}

function richTextSchema(field: BlockFieldData): z.ZodType<RichText> {
    const allowed = new Set<string>(field.marks ?? []);
    const mark = z
        .discriminatedUnion('type', [
            z.strictObject({ type: z.enum(['bold', 'italic', 'underline', 'strike', 'code']) }),
            z.strictObject({
                type: z.literal('link'),
                attrs: z.strictObject({
                    href: z.string().refine(isSafeUrl, { error: 'unsafeUrl' }),
                    target: z.literal('_blank').nullable(),
                }),
            }),
        ])
        .refine((value) => allowed.has(value.type), { error: 'invalid' });

    const text = z.strictObject({
        type: z.literal('text'),
        text: z
            .string()
            .min(1)
            .refine((value) => !RICH_TEXT_CONTROL.test(value)),
        marks: z
            .array(mark)
            .refine((marks) => new Set(marks.map((m) => m.type)).size === marks.length)
            .optional(),
    });

    return z
        .array(
            z.discriminatedUnion('type', [text, z.strictObject({ type: z.literal('hardBreak') })]),
            {
                error: 'invalid',
            },
        )
        .max(MAX_RICH_TEXT_NODES, { error: 'invalid' })
        .refine((value) => field.max === null || richTextLength(value) <= field.max, {
            error: 'tooLong',
        }) as z.ZodType<RichText>;
}

/** The check for one field's value. */
export function fieldSchema(field: BlockFieldData): z.ZodType {
    const schema = baseSchema(field);
    if (!field.required) {
        return schema;
    }

    return schema.refine(
        (value) => value !== '' && value !== null && !(Array.isArray(value) && value.length === 0),
        {
            error: 'required',
        },
    );
}

function baseSchema(field: BlockFieldData): z.ZodType {
    switch (field.type) {
        case 'string':
            return stringSchema(field, ONE_LINE_CONTROL);
        case 'text':
            return stringSchema(field, MULTI_LINE_CONTROL);
        case 'url':
            return stringSchema(field, ONE_LINE_CONTROL).refine(
                (value) => value === '' || isSafeUrl(value),
                {
                    error: 'unsafeUrl',
                },
            );
        case 'rich_text':
            return richTextSchema(field);
        case 'integer':
            return z
                .number({ error: 'invalid' })
                .int({ error: 'invalid' })
                .refine(
                    (value) =>
                        (field.min === null || value >= field.min) &&
                        (field.max === null || value <= field.max),
                    {
                        error: 'invalid',
                    },
                )
                .nullable();
        case 'media':
            return z
                .number({ error: 'invalid' })
                .int({ error: 'invalid' })
                .positive({ error: 'invalid' })
                .nullable();
        case 'boolean':
            return z.boolean({ error: 'invalid' });
        case 'enum':
            return z.custom<string | number>(
                (value) => (field.options ?? []).includes(value as string | number),
                {
                    error: 'invalid',
                },
            );
        case 'list':
            return z
                .array(objectSchema(field.fields ?? []), { error: 'invalid' })
                .refine((items) => field.max === null || items.length <= field.max, {
                    error: 'tooLong',
                })
                .refine(
                    (items) =>
                        field.min === null || items.length === 0 || items.length >= field.min,
                    {
                        error: 'tooShort',
                    },
                );
    }
}

/** Field values of a block (or a list item): only known fields; missing ones get defaults on save. */
function objectSchema(fields: readonly BlockFieldData[]) {
    return z.strictObject(
        Object.fromEntries(fields.map((field) => [field.name, fieldSchema(field).optional()])),
    );
}

/** The first problem with each field of a block (or a list item), by field name. */
export function attrsErrors(
    definition: Pick<BlockTypeData, 'fields'>,
    attrs: BlockAttrs,
): Record<string, FieldError> {
    const result = objectSchema(definition.fields).safeParse(attrs);
    if (result.success) {
        return {};
    }

    const errors: Record<string, FieldError> = {};
    for (const issue of result.error.issues) {
        // Unknown keys are reported on the object itself, with their names in `keys`.
        const names =
            issue.code === 'unrecognized_keys' ? issue.keys : [String(issue.path[0] ?? '')];
        for (const name of names) {
            if (errors[name] !== undefined) {
                continue;
            }
            const field = definition.fields.find((f) => f.name === name);
            const code = (CODES as readonly string[]).includes(issue.message)
                ? (issue.message as ErrorCode)
                : 'invalid';
            errors[name] = { code, max: field?.max ?? null, min: field?.min ?? null };
        }
    }

    return errors;
}

/**
 * Checks a whole document like the server does, with errors keyed by the same paths
 * (`content.0.attrs.url`), so server and client errors can be shown the same way. Blocks of a
 * type the server did not list are left alone: the server keeps them only if unchanged.
 */
export function validateDocument(
    blocks: readonly BlockNode[],
    definitions: ReadonlyMap<string, BlockTypeData>,
    path = 'content',
): Record<string, FieldError> {
    const errors: Record<string, FieldError> = {};
    const ids = new Set<string>();

    const visit = (list: readonly BlockNode[], prefix: string, parent: BlockTypeData | null) => {
        list.forEach((block, index) => {
            const at = `${prefix}.${index}`;
            if (!BLOCK_ID_PATTERN.test(block.id) || ids.has(block.id)) {
                errors[`${at}.id`] = { code: 'invalid' };
            }
            ids.add(block.id);

            const definition = definitions.get(block.type);
            if (definition === undefined) {
                return;
            }
            if (!fits(definition, parent)) {
                errors[`${at}.type`] = { code: 'invalid' };
            }
            if (block.v !== definition.version) {
                errors[`${at}.v`] = { code: 'invalid' };
            }
            for (const [name, error] of Object.entries(attrsErrors(definition, block.attrs))) {
                errors[`${at}.attrs.${name}`] = error;
            }

            const children = block.children ?? [];
            if (definition.children === null) {
                if (children.length > 0) {
                    errors[`${at}.children`] = { code: 'invalid' };
                }
            } else {
                if (definition.children.max !== null && children.length > definition.children.max) {
                    errors[`${at}.children`] = { code: 'tooLong', max: definition.children.max };
                }
                visit(children, `${at}.children`, definition);
            }
        });
    };

    visit(blocks, path, null);

    return errors;
}

/**
 * Whether a block of this type may be placed in the container (null: the top level): the
 * type's `parents` and the container's children rule, as the server's BlockValidator::fits.
 */
export function fits(definition: BlockTypeData, parent: BlockTypeData | null): boolean {
    if (
        definition.parents !== null &&
        (parent === null || !definition.parents.includes(parent.name))
    ) {
        return false;
    }
    if (parent === null) {
        return true;
    }
    const rule = parent.children;

    return (
        rule !== null &&
        !rule.except.includes(definition.name) &&
        (rule.allowed === null || rule.allowed.includes(definition.name))
    );
}

/** Every field at its default, as a new block of this type starts. */
export function defaultAttrs(definition: Pick<BlockTypeData, 'fields'>): BlockAttrs {
    return Object.fromEntries(
        definition.fields.map((field) => [field.name, structuredClone(field.default)]),
    );
}

const ID_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789-_';

/** A random block id: 12 characters from 64, so 72 bits of randomness. */
export function newBlockId(): string {
    const bytes = crypto.getRandomValues(new Uint8Array(12));

    return Array.from(bytes, (byte) => ID_ALPHABET[byte % 64]).join('');
}

export function createBlock(definition: BlockTypeData): BlockNode {
    return {
        id: newBlockId(),
        type: definition.name,
        v: definition.version,
        attrs: defaultAttrs(definition),
        ...(definition.children === null ? {} : { children: [] }),
    };
}

/** A new block of this type, as its editor wants it to start (columns with their columns). */
export function createBlockWith(
    name: string,
    definitions: ReadonlyMap<string, BlockTypeData>,
    registry: BlockRegistry,
): BlockNode | null {
    const definition = definitions.get(name);
    if (definition === undefined) {
        return null;
    }
    const block = createBlock(definition);
    const create = registry.get(name)?.create;

    return create === undefined ? block : create(block, definitions);
}

/**
 * Blocks from the API as the editor holds them. PHP sends a block without fields as
 * `"attrs": []`; that becomes `{}`.
 */
export function loadBlocks(raw: unknown): BlockNode[] {
    if (!Array.isArray(raw)) {
        return [];
    }

    return raw.map((item) => {
        const block = item as BlockNode;
        const attrs = Array.isArray(block.attrs) ? {} : block.attrs;
        return block.children === undefined
            ? { ...block, attrs }
            : { ...block, attrs, children: loadBlocks(block.children) };
    });
}
