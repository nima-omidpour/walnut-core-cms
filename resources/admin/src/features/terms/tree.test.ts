import { describe, expect, it } from 'vitest';
import { dropTerm, flattenTerms, moveTerm, toOrder, type FlatTerm } from './tree';

const term = (id: number, parent_id: number | null, position: number, name = `t${id}`) => ({
    id,
    parent_id,
    position,
    name,
    slug: `s${id}`,
});

// News(1) > [Local(2) > [City(3)], World(4)], Sport(5), Tech(6)
const TERMS = [
    term(5, null, 1, 'Sport'),
    term(4, 1, 1, 'World'),
    term(3, 2, 0, 'City'),
    term(1, null, 0, 'News'),
    term(2, 1, 0, 'Local'),
    term(6, null, 2, 'Tech'),
];

/** "name@depth" in tree order, the easiest shape to read in a failing test. */
const shape = (nodes: FlatTerm[] | null) => nodes?.map((n) => `${n.name}@${n.depth}`);

describe('flattenTerms', () => {
    it('puts children under their parent, in position order', () => {
        expect(shape(flattenTerms(TERMS, true))).toEqual([
            'News@0',
            'Local@1',
            'City@2',
            'World@1',
            'Sport@0',
            'Tech@0',
        ]);
    });

    it('lists a flat taxonomy, and terms with a missing parent, at the top level', () => {
        expect(shape(flattenTerms(TERMS, false))?.every((s) => s.endsWith('@0'))).toBe(true);
        expect(shape(flattenTerms([term(1, 99, 0, 'Lost')], true))).toEqual(['Lost@0']);
    });

    it('shows terms caught in a parent loop once, at the top level', () => {
        const loop = [term(1, 2, 0, 'A'), term(2, 1, 0, 'B')];
        expect(shape(flattenTerms(loop, true))).toEqual(['A@0', 'B@0']);
    });
});

describe('moveTerm (keyboard)', () => {
    const nodes = flattenTerms(TERMS, true);

    it('moves a term up and down among its siblings, with its children', () => {
        expect(shape(moveTerm(nodes, 4, 'up', true))).toEqual([
            'News@0',
            'World@1',
            'Local@1',
            'City@2',
            'Sport@0',
            'Tech@0',
        ]);
        expect(shape(moveTerm(nodes, 1, 'down', true))).toEqual([
            'Sport@0',
            'News@0',
            'Local@1',
            'City@2',
            'World@1',
            'Tech@0',
        ]);
    });

    it('refuses moves past the first or last sibling', () => {
        expect(moveTerm(nodes, 2, 'up', true)).toBeNull();
        expect(moveTerm(nodes, 4, 'down', true)).toBeNull();
        expect(moveTerm(nodes, 6, 'down', true)).toBeNull();
    });

    it('nests a term under the sibling above, and takes it out again', () => {
        const indented = moveTerm(nodes, 5, 'indent', true);
        expect(shape(indented)).toEqual([
            'News@0',
            'Local@1',
            'City@2',
            'World@1',
            'Sport@1',
            'Tech@0',
        ]);
        expect(indented?.find((n) => n.id === 5)?.parent_id).toBe(1);

        // Local leaves News and lands right after it; World stays with News.
        expect(shape(moveTerm(nodes, 2, 'outdent', true))).toEqual([
            'News@0',
            'World@1',
            'Local@0',
            'City@1',
            'Sport@0',
            'Tech@0',
        ]);
    });

    it('never nests in a flat taxonomy or above the top level', () => {
        const flat = flattenTerms(TERMS, false);
        expect(moveTerm(flat, 5, 'indent', false)).toBeNull();
        expect(moveTerm(nodes, 1, 'outdent', true)).toBeNull();
        expect(moveTerm(nodes, 1, 'indent', true)).toBeNull();
    });
});

describe('dropTerm (drag and drop)', () => {
    const nodes = flattenTerms(TERMS, true);

    it('drops a term with its children on another row at the same level', () => {
        // News (and Local, City, World) dragged onto Tech, no sideways movement.
        expect(shape(dropTerm(nodes, 1, 6, 0, true))).toEqual([
            'Sport@0',
            'Tech@0',
            'News@0',
            'Local@1',
            'City@2',
            'World@1',
        ]);
    });

    it('nests by dragging sideways, as deep as the row above allows', () => {
        // Tech dropped in place, dragged one level in: it becomes Sport's child.
        const once = dropTerm(nodes, 6, 6, 1, true);
        expect(shape(once)?.at(-1)).toBe('Tech@1');
        expect(once?.find((n) => n.id === 6)?.parent_id).toBe(5);

        // Five levels in is clamped to one below the row above.
        expect(shape(dropTerm(nodes, 6, 6, 5, true))?.at(-1)).toBe('Tech@1');
    });

    it('keeps a term deep enough for the row below it', () => {
        // City dragged out to the top level just above World: World is still News's child,
        // so City cannot go higher than World.
        const result = dropTerm(nodes, 3, 3, -5, true);
        expect(shape(result)).toEqual([
            'News@0',
            'Local@1',
            'City@1',
            'World@1',
            'Sport@0',
            'Tech@0',
        ]);
        expect(result?.find((n) => n.id === 3)?.parent_id).toBe(1);
    });

    it('never nests in a flat taxonomy', () => {
        const flat = flattenTerms(TERMS, false);
        expect(dropTerm(flat, 6, 5, 3, false)?.every((n) => n.depth === 0)).toBe(true);
    });

    it('sends every term with its new parent and position', () => {
        // Tech dragged up onto City (it takes City's place) and two levels in: under Local.
        const dropped = dropTerm(nodes, 6, 3, 2, true);
        expect(toOrder(dropped ?? [])).toEqual([
            { id: 1, parent_id: null, position: 0 },
            { id: 2, parent_id: 1, position: 0 },
            { id: 6, parent_id: 2, position: 0 },
            { id: 3, parent_id: 2, position: 1 },
            { id: 4, parent_id: 1, position: 1 },
            { id: 5, parent_id: null, position: 1 },
        ]);
    });
});
