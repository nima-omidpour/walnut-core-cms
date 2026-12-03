// @vitest-environment jsdom
import type { Editor } from '@tiptap/core';
import { act, cleanup, render, screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { useState } from 'react';
import { afterEach, describe, expect, it } from 'vitest';
import i18n from '../../i18n';
import type { BlockTypeData } from '../../types/generated';
import { definitionsByName } from './api';
import { BlockEdit } from './BlockEdit';
import { blockRegistry } from './default-registry';
import coreBlockTypes from './fixtures/core-block-types.json';
import { loadBlocks, validateDocument } from './schema';
import type { BlockNode } from './types';

const definitions = definitionsByName(coreBlockTypes as BlockTypeData[]);
const t = (key: string) => i18n.t(key);

afterEach(() => {
    cleanup();
});

/** A tiny page editor: loads stored JSON, edits each block, and "saves" the JSON it holds. */
function Harness({
    stored,
    onSave,
    types = definitions,
}: {
    stored: string;
    onSave: (json: string) => void;
    types?: ReadonlyMap<string, BlockTypeData>;
}) {
    const [blocks, setBlocks] = useState<BlockNode[]>(() => loadBlocks(JSON.parse(stored)));

    return (
        <>
            {blocks.map((block) => (
                <BlockEdit
                    key={block.id}
                    block={block}
                    registry={blockRegistry}
                    definitions={types}
                    onChange={(update) =>
                        setBlocks((all) => all.map((b) => (b.id === block.id ? update(b) : b)))
                    }
                />
            ))}
            <button type="button" onClick={() => onSave(JSON.stringify(blocks))}>
                save
            </button>
        </>
    );
}

async function editAndSave(
    stored: unknown,
    edit: () => Promise<void>,
    types = definitions,
): Promise<BlockNode[]> {
    let saved = '';
    render(
        <Harness stored={JSON.stringify(stored)} types={types} onSave={(json) => (saved = json)} />,
    );
    await edit();
    await userEvent.click(screen.getByRole('button', { name: 'save' }));

    return JSON.parse(saved) as BlockNode[];
}

/** The Tiptap editor behind a rich text field (Tiptap puts it on its element). */
function tiptap(label: string): Editor {
    return (screen.getByRole('textbox', { name: label }) as HTMLElement & { editor: Editor })
        .editor;
}

const storedHeading = {
    id: 'heading-0001',
    type: 'heading',
    v: 1,
    attrs: { level: 2, text: [{ type: 'text', text: 'سلام' }], anchor: '' },
};

const storedButton = {
    id: 'button-0001',
    type: 'button',
    v: 1,
    attrs: { label: 'تماس', url: '/contact', style: 'primary', align: 'start', new_tab: false },
};

describe('heading block', () => {
    it('loads its JSON, is edited, and saves valid JSON', async () => {
        const saved = await editAndSave([storedHeading], async () => {
            const field = screen.getByRole('textbox', { name: t('blocks.heading.text') });
            expect(field.textContent).toBe('سلام');
            expect(field.getAttribute('dir')).toBe('auto');

            await userEvent.click(
                screen.getByRole('button', {
                    name: i18n.t('blocks.heading.levelOption', { level: '۳' }),
                }),
            );
            act(() => {
                tiptap(t('blocks.heading.text')).chain().focus('end').insertContent(' دنیا').run();
                tiptap(t('blocks.heading.text')).chain().selectAll().toggleBold().run();
            });
            await userEvent.type(screen.getByLabelText(t('blocks.heading.anchor')), 'معرفی');
        });

        expect(saved).toEqual([
            {
                id: 'heading-0001',
                type: 'heading',
                v: 1,
                attrs: {
                    level: 3,
                    text: [{ type: 'text', text: 'سلام دنیا', marks: [{ type: 'bold' }] }],
                    anchor: 'معرفی',
                },
            },
        ]);
        expect(validateDocument(saved, definitions)).toEqual({});
    });

    it('offers only the levels and formatting the server allows', async () => {
        render(<Harness stored={JSON.stringify([storedHeading])} onSave={() => {}} />);

        const levels = screen.getByRole('group', { name: t('blocks.heading.level') });
        expect(levels.querySelectorAll('button')).toHaveLength(5);
        expect(
            screen
                .getByRole('button', { name: i18n.t('blocks.heading.levelOption', { level: '۲' }) })
                .getAttribute('aria-pressed'),
        ).toBe('true');

        const editor = tiptap(t('blocks.heading.text'));
        // Heading text allows bold, italic, code and links, but not underline.
        expect(editor.extensionManager.extensions.map((e) => e.name)).toEqual(
            expect.arrayContaining(['bold', 'italic', 'code', 'link']),
        );
        expect(editor.extensionManager.extensions.map((e) => e.name)).not.toContain('underline');
    });

    it('shows a problem next to the field', async () => {
        render(<Harness stored={JSON.stringify([storedHeading])} onSave={() => {}} />);

        await userEvent.type(screen.getByLabelText(t('blocks.heading.anchor')), 'دو کلمه');

        expect(await screen.findByText(t('blocks.errors.pattern'))).toBeTruthy();
        expect(screen.getByLabelText(t('blocks.heading.anchor')).getAttribute('aria-invalid')).toBe(
            'true',
        );
    });
});

describe('button block', () => {
    it('loads its JSON, is edited, and saves valid JSON', async () => {
        const saved = await editAndSave([storedButton], async () => {
            const text = screen.getByLabelText(t('blocks.button.text'));
            await userEvent.clear(text);
            await userEvent.type(text, 'درخواست مشاوره');
            const url = screen.getByLabelText(t('blocks.button.url'));
            await userEvent.clear(url);
            await userEvent.type(url, 'https://example.com/form');
            await userEvent.click(
                screen.getByRole('button', { name: t('blocks.button.styles.outline') }),
            );
            await userEvent.click(
                screen.getByRole('button', { name: t('blocks.button.aligns.center') }),
            );
            await userEvent.click(screen.getByLabelText(t('blocks.button.newTab')));
        });

        expect(saved).toEqual([
            {
                id: 'button-0001',
                type: 'button',
                v: 1,
                attrs: {
                    label: 'درخواست مشاوره',
                    url: 'https://example.com/form',
                    style: 'outline',
                    align: 'center',
                    new_tab: true,
                },
            },
        ]);
        expect(validateDocument(saved, definitions)).toEqual({});
    });

    it('flags a link the server would refuse', async () => {
        const saved = await editAndSave([storedButton], async () => {
            const url = screen.getByLabelText(t('blocks.button.url'));
            await userEvent.clear(url);
            await userEvent.type(url, 'javascript:alert(1)');
            expect(await screen.findByText(t('blocks.errors.unsafeUrl'))).toBeTruthy();
        });

        expect(validateDocument(saved, definitions)).toHaveProperty(
            ['content.0.attrs.url', 'code'],
            'unsafeUrl',
        );
    });
});

describe('blocks without an editor here', () => {
    it('are edited with the generic form built from their fields', async () => {
        const callout: BlockTypeData = {
            name: 'test/callout',
            version: 3,
            label: 'Callout',
            category: 'text',
            children: null,
            parents: null,
            permission: null,
            fields: [
                {
                    name: 'tone',
                    type: 'enum',
                    label: 'Tone',
                    required: false,
                    default: 'note',
                    min: null,
                    max: null,
                    pattern: null,
                    options: ['note', 'warning'],
                    marks: null,
                    fields: null,
                },
                {
                    name: 'title',
                    type: 'string',
                    label: 'Title',
                    required: true,
                    default: '',
                    min: null,
                    max: 50,
                    pattern: null,
                    options: null,
                    marks: null,
                    fields: null,
                },
            ],
        };
        const withCallout = new Map([...definitions, [callout.name, callout]]);
        const stored = [
            { id: 'callout-0001', type: 'test/callout', v: 3, attrs: { tone: 'note', title: '' } },
        ];

        const saved = await editAndSave(
            stored,
            async () => {
                expect(screen.getByRole('region', { name: 'Callout' })).toBeTruthy();
                expect(screen.getByText(t('blocks.errors.required'))).toBeTruthy();
                await userEvent.selectOptions(screen.getByLabelText('Tone'), 'warning');
                await userEvent.type(screen.getByLabelText('Title'), 'توجه');
                await waitFor(() =>
                    expect(screen.queryByText(t('blocks.errors.required'))).toBeNull(),
                );
            },
            withCallout,
        );

        expect(saved[0]!.attrs).toEqual({ tone: 'warning', title: 'توجه' });
        expect(validateDocument(saved, withCallout)).toEqual({});
    });

    it('are shown as unavailable and kept unchanged when the server does not know them', async () => {
        const slider = { id: 'slider-0001', type: 'gallery/slider', v: 4, attrs: { speed: 3 } };

        const saved = await editAndSave([slider, storedButton], async () => {
            expect(screen.getByRole('region', { name: t('blocks.unavailable') })).toBeTruthy();
        });

        expect(saved[0]).toEqual(slider);
    });
});
