import { describe, expect, it } from 'vitest';
import { blockRegistry, registerCoreBlockEditors } from './default-registry';
import { BlockRegistry, DuplicateBlockEditorError, type BlockEditor } from './registry';

const editor = (name: string): BlockEditor => ({ name, Edit: () => null });

describe('block registry', () => {
    it('registers editors and finds them by name, in order', () => {
        const registry = new BlockRegistry();
        registry.register(editor('quote'));
        registry.register(editor('shop/product-grid'));

        expect(registry.has('quote')).toBe(true);
        expect(registry.get('shop/product-grid')?.name).toBe('shop/product-grid');
        expect(registry.get('slider')).toBeUndefined();
        expect(registry.names()).toEqual(['quote', 'shop/product-grid']);
    });

    it('rejects a second editor with the same name and keeps the first', () => {
        const registry = new BlockRegistry();
        const first = editor('quote');
        registry.register(first);

        expect(() => registry.register(editor('quote'))).toThrow(DuplicateBlockEditorError);
        expect(registry.get('quote')).toBe(first);
    });

    it.each(['Quote', 'call_to_action', 'shop/grid/item', 'shop.grid', '-quote', ''])(
        'rejects the name "%s", as the server does',
        (name) => {
            expect(() => new BlockRegistry().register(editor(name))).toThrow(
                'is not a valid block name',
            );
        },
    );

    it('has the core block editors', () => {
        expect(blockRegistry.names()).toEqual([
            'paragraph',
            'heading',
            'image',
            'gallery',
            'video',
            'button',
            'columns',
            'column',
            'quote',
            'html',
            'faq',
            'cta',
            'divider',
        ]);
        expect(() => registerCoreBlockEditors(blockRegistry)).toThrow(DuplicateBlockEditorError);
    });
});
