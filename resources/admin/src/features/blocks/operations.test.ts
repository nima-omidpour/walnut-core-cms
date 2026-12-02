import { describe, expect, it } from 'vitest';
import { resizeColumns } from './core/columns';
import {
    cloneWithNewIds,
    duplicateBlock,
    insertBlock,
    moveBlock,
    moveIndex,
    removeBlock,
} from './operations';
import { definitions } from './test-utils';
import type { BlockNode } from './types';
import { parseVideoUrl, videoPageUrl } from './video-url';

const block = (id: string, children?: BlockNode[]): BlockNode => ({
    id,
    type: 'paragraph',
    v: 1,
    attrs: { text: [] },
    ...(children === undefined ? {} : { children }),
});
const ids = (blocks: BlockNode[]) => blocks.map((b) => b.id);
const abc = () => [block('a-000001'), block('b-000001'), block('c-000001')];

describe('list operations', () => {
    it('move a block and stop at the edges', () => {
        expect(ids(moveBlock(abc(), 'a-000001', 1))).toEqual(['b-000001', 'a-000001', 'c-000001']);
        expect(ids(moveBlock(abc(), 'a-000001', -1))).toEqual(['a-000001', 'b-000001', 'c-000001']);
        expect(ids(moveBlock(abc(), 'c-000001', 1))).toEqual(['a-000001', 'b-000001', 'c-000001']);
    });

    it('move by index as drag and drop reports it', () => {
        expect(ids(moveIndex(abc(), 0, 2))).toEqual(['b-000001', 'c-000001', 'a-000001']);
        expect(ids(moveIndex(abc(), 2, 0))).toEqual(['c-000001', 'a-000001', 'b-000001']);
    });

    it('duplicate with new ids for the block and its children', () => {
        const list = [block('row-0001', [block('in-00001')])];
        const { blocks, id } = duplicateBlock(list, 'row-0001');

        expect(blocks).toHaveLength(2);
        expect(id).toBe(blocks[1]!.id);
        expect(blocks[1]!.id).not.toBe('row-0001');
        expect(blocks[1]!.children![0]!.id).not.toBe('in-00001');
        expect(cloneWithNewIds(list[0]!).attrs).not.toBe(list[0]!.attrs);
    });

    it('remove and say which block to focus next', () => {
        expect(removeBlock(abc(), 'b-000001')).toEqual({
            blocks: [abc()[0], abc()[2]],
            focus: 'a-000001',
        });
        expect(removeBlock(abc(), 'a-000001').focus).toBe('b-000001');
        expect(removeBlock([block('a-000001')], 'a-000001').focus).toBeNull();
    });

    it('insert after a block or at the end', () => {
        expect(ids(insertBlock(abc(), block('n-000001'), 'a-000001'))).toEqual([
            'a-000001',
            'n-000001',
            'b-000001',
            'c-000001',
        ]);
        expect(ids(insertBlock(abc(), block('n-000001'), null)).at(-1)).toBe('n-000001');
    });

    it('never change the list they are given', () => {
        const list = abc();
        moveBlock(list, 'a-000001', 1);
        removeBlock(list, 'a-000001');
        expect(ids(list)).toEqual(['a-000001', 'b-000001', 'c-000001']);
    });
});

describe('column layouts', () => {
    const column = definitions.get('column')!;

    it('add empty columns', () => {
        const columns = resizeColumns([block('col-0001', [])], 3, column);
        expect(columns.map((c) => c.type)).toEqual(['paragraph', 'column', 'column']);
        expect(columns[2]!.children).toEqual([]);
    });

    it('move the blocks of removed columns into the last one kept', () => {
        const columns = resizeColumns(
            [
                block('col-0001', [block('x-000001')]),
                block('col-0002', [block('y-000001')]),
                block('col-0003', [block('z-000001')]),
            ],
            1,
            column,
        );
        expect(ids(columns)).toEqual(['col-0001']);
        expect(ids(columns[0]!.children!)).toEqual(['x-000001', 'y-000001', 'z-000001']);
    });
});

describe('video addresses', () => {
    it.each([
        ['https://www.aparat.com/v/abC12', 'aparat', 'abC12'],
        ['https://aparat.com/video/video/embed/videohash/Xy9z8/vt/frame', 'aparat', 'Xy9z8'],
        ['https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=1', 'youtube', 'dQw4w9WgXcQ'],
        ['https://youtu.be/dQw4w9WgXcQ', 'youtube', 'dQw4w9WgXcQ'],
        ['https://m.youtube.com/shorts/dQw4w9WgXcQ', 'youtube', 'dQw4w9WgXcQ'],
        ['https://vimeo.com/76979871', 'vimeo', '76979871'],
        ['https://player.vimeo.com/video/76979871', 'vimeo', '76979871'],
    ])('reads %s', (url, provider, id) => {
        expect(parseVideoUrl(url)).toEqual({ provider, id });
    });

    it.each([
        'abC12',
        'javascript:alert(1)',
        'https://evil.example/v/abC12',
        'https://www.aparat.com/v/a-b',
        'https://www.youtube.com/watch?v=short',
        'ftp://vimeo.com/76979871',
        '<iframe src="https://www.aparat.com/v/abC12">',
    ])('refuses %s', (url) => {
        expect(parseVideoUrl(url)).toBeNull();
    });

    it('builds the page address of a stored video', () => {
        expect(videoPageUrl('aparat', 'abC12')).toBe('https://www.aparat.com/v/abC12');
        expect(parseVideoUrl(videoPageUrl('youtube', 'dQw4w9WgXcQ'))).toEqual({
            provider: 'youtube',
            id: 'dQw4w9WgXcQ',
        });
    });
});
