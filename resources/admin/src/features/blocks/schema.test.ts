import { describe, expect, it } from 'vitest';
import { isSafeUrl } from '../../lib/safe-url';
import type { BlockTypeData } from '../../types/generated';
import { definitionsByName } from './api';
import coreBlockTypes from './fixtures/core-block-types.json';
import { fromTiptapDoc, plainText, toTiptapDoc } from './rich-text';
import { createBlock, loadBlocks, validateDocument } from './schema';
import type { BlockNode, RichText } from './types';

// The core block types exactly as GET /blocks returns them (kept in step by a PHP test).
const definitions = definitionsByName(coreBlockTypes as BlockTypeData[]);
const heading = definitions.get('heading')!;
const button = definitions.get('button')!;

const block = (type: string, attrs: Record<string, unknown>, id = `${type}-0001`): BlockNode => ({
    id,
    type,
    v: 1,
    attrs: { ...createBlock(definitions.get(type)!).attrs, ...attrs },
});

describe('safe URLs', () => {
    it.each([
        'https://example.com/fa/درباره',
        'http://example.com',
        'mailto:a@b.ir',
        'tel:+98',
        '/about',
        '#faq',
        '?page=2',
    ])('allows %s', (url) => expect(isSafeUrl(url)).toBe(true));

    it.each([
        'javascript:alert(1)',
        'JaVaScRiPt:alert(1)',
        '  javascript:alert(1)',
        'java\tscript:alert(1)',
        'java\nscript:alert(1)',
        'javascript&#58;alert(1)',
        'data:text/html,x',
        'VBScript:msgbox(1)',
        'about',
        'https://',
        '/about\u0000',
        '',
    ])('refuses %j', (url) => expect(isSafeUrl(url)).toBe(false));
});

describe('block checks built from the server definitions', () => {
    it('accept valid reference blocks', () => {
        const text: RichText = [
            { type: 'text', text: 'مهم', marks: [{ type: 'bold' }] },
            { type: 'hardBreak' },
            {
                type: 'text',
                text: 'لینک',
                marks: [{ type: 'link', attrs: { href: '/about', target: '_blank' } }],
            },
        ];

        expect(
            validateDocument(
                [
                    block('heading', { level: 3, text, anchor: 'سوالات-متداول' }),
                    block('button', { label: 'تماس', url: 'tel:+982100000000', style: 'outline' }),
                ],
                definitions,
            ),
        ).toEqual({});
    });

    it('report problems by the same paths as the server', () => {
        const errors = validateDocument(
            [
                block('heading', { level: '2', anchor: 'has space', colour: 'red' }),
                block('button', {
                    url: 'javascript:alert(1)',
                    label: 'ب'.repeat(101),
                    new_tab: 'yes',
                }),
            ],
            definitions,
        );

        expect(errors).toEqual({
            'content.0.attrs.level': { code: 'invalid', max: null, min: null },
            'content.0.attrs.anchor': { code: 'pattern', max: 100, min: null },
            'content.0.attrs.colour': { code: 'invalid', max: null, min: null },
            'content.1.attrs.url': { code: 'unsafeUrl', max: 2048, min: null },
            'content.1.attrs.label': { code: 'tooLong', max: 100, min: null },
            'content.1.attrs.new_tab': { code: 'invalid', max: null, min: null },
        });
    });

    it('check rich text marks, links and length', () => {
        const unsafe: RichText = [
            {
                type: 'text',
                text: 'x',
                marks: [{ type: 'link', attrs: { href: 'javascript:x', target: null } }],
            },
        ];

        expect(
            validateDocument(
                [
                    block('heading', {
                        text: [{ type: 'text', text: 'x', marks: [{ type: 'underline' }] }],
                    }),
                ],
                definitions,
            ),
        ).toHaveProperty(['content.0.attrs.text', 'code'], 'invalid');
        expect(validateDocument([block('heading', { text: unsafe })], definitions)).toHaveProperty(
            ['content.0.attrs.text', 'code'],
            'unsafeUrl',
        );
        expect(
            validateDocument(
                [block('heading', { text: [{ type: 'text', text: 'a'.repeat(301) }] })],
                definitions,
            ),
        ).toHaveProperty(['content.0.attrs.text', 'code'], 'tooLong');
    });

    it('check ids, versions and children', () => {
        const errors = validateDocument(
            [
                block('heading', {}, 'same-id-01'),
                block('heading', {}, 'same-id-01'),
                { ...block('button', {}, 'short'), v: 2 },
                {
                    ...block('heading', {}, 'heading-0002'),
                    children: [block('button', {}, 'button-0002')],
                },
            ],
            definitions,
        );

        expect(Object.keys(errors)).toEqual([
            'content.1.id',
            'content.2.id',
            'content.2.v',
            'content.3.children',
        ]);
    });

    it('leave blocks of unknown types to the server', () => {
        const slider: BlockNode = {
            id: 'slider-0001',
            type: 'gallery/slider',
            v: 4,
            attrs: { speed: 3 },
        };

        expect(validateDocument([slider], definitions)).toEqual({});
    });

    it('create new blocks with the server defaults', () => {
        const created = createBlock(button);

        expect(created).toMatchObject({
            type: 'button',
            v: 1,
            attrs: { label: '', url: '', style: 'primary', align: 'start', new_tab: false },
        });
        expect(created.id).toMatch(/^[A-Za-z0-9_-]{12}$/);
        expect(createBlock(heading).attrs).toEqual({ level: 2, text: [], anchor: '' });
        expect(createBlock(heading).id).not.toBe(createBlock(heading).id);
    });

    it('load blocks without fields as an empty object', () => {
        expect(
            loadBlocks([{ id: 'divider-01', type: 'divider', v: 1, attrs: [] }])[0]!.attrs,
        ).toEqual({});
        expect(loadBlocks(null)).toEqual([]);
    });
});

describe('rich text and Tiptap', () => {
    it('round-trips stored rich text through a Tiptap document', () => {
        const text: RichText = [
            { type: 'text', text: 'سلام ' },
            {
                type: 'text',
                text: 'دنیا',
                marks: [{ type: 'italic' }, { type: 'link', attrs: { href: '/a', target: null } }],
            },
            { type: 'hardBreak' },
            { type: 'text', text: 'end' },
        ];

        expect(fromTiptapDoc(toTiptapDoc(text))).toEqual(text);
        expect(toTiptapDoc([])).toEqual({ type: 'doc', content: [{ type: 'paragraph' }] });
        expect(plainText(text)).toBe('سلام دنیا\nend');
    });

    it('keeps only what the server accepts from Tiptap JSON', () => {
        expect(
            fromTiptapDoc({
                type: 'doc',
                content: [
                    {
                        type: 'paragraph',
                        content: [
                            {
                                type: 'text',
                                text: 'a',
                                marks: [
                                    {
                                        type: 'link',
                                        attrs: {
                                            href: '/x',
                                            target: '_self',
                                            rel: 'nofollow',
                                            class: null,
                                        },
                                    },
                                    { type: 'highlight' },
                                ],
                            },
                            { type: 'image', attrs: { src: 'x' } },
                        ],
                    },
                    { type: 'paragraph', content: [{ type: 'text', text: 'b', marks: [] }] },
                ],
            }),
        ).toEqual([
            {
                type: 'text',
                text: 'a',
                marks: [{ type: 'link', attrs: { href: '/x', target: null } }],
            },
            { type: 'hardBreak' },
            { type: 'text', text: 'b' },
        ]);
    });
});
