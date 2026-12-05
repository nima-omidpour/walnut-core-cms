import type { TaxonomyTermData } from '../../types/generated';

/** A term in tree order (depth first), with its depth; parents are worked out from depths. */
export type FlatTerm = {
    id: number;
    parent_id: number | null;
    depth: number;
    name: string;
    slug: string;
};

/** One row of PUT /taxonomies/{id}/terms/order. */
export type TermOrderItem = { id: number; parent_id: number | null; position: number };

type TermLike = Pick<TaxonomyTermData, 'id' | 'parent_id' | 'position' | 'name' | 'slug'>;

function compareTerms(a: TermLike, b: TermLike): number {
    return a.position - b.position || a.name.localeCompare(b.name, 'fa') || a.id - b.id;
}

/**
 * The terms in tree order. A term whose parent is missing (or any term of a flat taxonomy)
 * is shown at the top level, so nothing is ever hidden.
 */
export function flattenTerms(terms: TermLike[], hierarchical: boolean): FlatTerm[] {
    const ids = new Set(terms.map((term) => term.id));
    const parentOf = (term: TermLike): number | null =>
        hierarchical && term.parent_id !== null && ids.has(term.parent_id) ? term.parent_id : null;

    const children = new Map<number | null, TermLike[]>();
    for (const term of terms) {
        const parent = parentOf(term);
        children.set(parent, [...(children.get(parent) ?? []), term]);
    }

    const result: FlatTerm[] = [];
    const seen = new Set<number>();
    const walk = (parent: number | null, depth: number): void => {
        for (const term of [...(children.get(parent) ?? [])].sort(compareTerms)) {
            if (seen.has(term.id)) {
                continue; // a loop in stored data: show each term once
            }
            seen.add(term.id);
            result.push({
                id: term.id,
                parent_id: parent,
                depth,
                name: term.name,
                slug: term.slug,
            });
            walk(term.id, depth + 1);
        }
    };
    walk(null, 0);

    // Terms caught in a parent loop never hang off the root: show them at the top level.
    for (const term of [...terms].sort(compareTerms)) {
        if (!seen.has(term.id)) {
            seen.add(term.id);
            result.push({
                id: term.id,
                parent_id: null,
                depth: 0,
                name: term.name,
                slug: term.slug,
            });
        }
    }

    return result;
}

/** What the tree moves need of a row: its id, parent and depth. Terms and menu items use them. */
export type TreeNode = { id: number; parent_id: number | null; depth: number };

/** Sets each row's parent from the depths: the nearest earlier row one level up. */
function withParents<T extends TreeNode>(nodes: T[]): T[] {
    const stack: number[] = [];
    return nodes.map((node) => {
        stack.length = node.depth;
        const parent = node.depth === 0 ? null : (stack[node.depth - 1] ?? null);
        stack[node.depth] = node.id;
        return { ...node, parent_id: parent };
    });
}

/** The index just past a term's last descendant. */
function subtreeEnd(nodes: TreeNode[], index: number): number {
    const depth = nodes[index]?.depth ?? 0;
    let end = index + 1;
    while (end < nodes.length && (nodes[end]?.depth ?? 0) > depth) {
        end++;
    }
    return end;
}

/** The ids of a term and everything under it. */
export function subtreeIds(nodes: TreeNode[], id: number): Set<number> {
    const index = nodes.findIndex((node) => node.id === id);
    if (index === -1) {
        return new Set();
    }
    return new Set(nodes.slice(index, subtreeEnd(nodes, index)).map((node) => node.id));
}

/** The index of the sibling just before a term, or -1. */
/** How many levels a row's subtree reaches below the row itself (0 without children). */
function subtreeHeight(nodes: TreeNode[], index: number): number {
    const depth = nodes[index]?.depth ?? 0;
    let height = 0;
    for (let i = index + 1; i < subtreeEnd(nodes, index); i++) {
        height = Math.max(height, (nodes[i]?.depth ?? 0) - depth);
    }
    return height;
}

function previousSibling(nodes: TreeNode[], index: number): number {
    const depth = nodes[index]?.depth ?? 0;
    for (let i = index - 1; i >= 0; i--) {
        const d = nodes[i]?.depth ?? 0;
        if (d === depth) {
            return i;
        }
        if (d < depth) {
            return -1;
        }
    }
    return -1;
}

export type TermMove = 'up' | 'down' | 'indent' | 'outdent';

/**
 * What a move button can do for this row right now. `maxDepth` is the deepest level allowed
 * (0 is the top level); unlimited by default.
 */
export function availableMoves(
    nodes: TreeNode[],
    id: number,
    hierarchical: boolean,
    maxDepth = Infinity,
): Record<TermMove, boolean> {
    return {
        up: moveTerm(nodes, id, 'up', hierarchical, maxDepth) !== null,
        down: moveTerm(nodes, id, 'down', hierarchical, maxDepth) !== null,
        indent: moveTerm(nodes, id, 'indent', hierarchical, maxDepth) !== null,
        outdent: moveTerm(nodes, id, 'outdent', hierarchical, maxDepth) !== null,
    };
}

/**
 * The keyboard moves (the buttons beside each row). A row always moves with its children.
 * Returns the new order, or null when the move is not possible.
 */
export function moveTerm<T extends TreeNode>(
    nodes: T[],
    id: number,
    move: TermMove,
    hierarchical: boolean,
    maxDepth = Infinity,
): T[] | null {
    const index = nodes.findIndex((node) => node.id === id);
    if (index === -1) {
        return null;
    }
    const node = nodes[index] as T;
    const end = subtreeEnd(nodes, index);
    const block = nodes.slice(index, end);
    const rest = [...nodes.slice(0, index), ...nodes.slice(end)];

    switch (move) {
        case 'up': {
            const before = previousSibling(nodes, index);
            if (before === -1) {
                return null;
            }
            return withParents([...rest.slice(0, before), ...block, ...rest.slice(before)]);
        }
        case 'down': {
            const next = nodes[end];
            if (next === undefined || next.depth !== node.depth) {
                return null;
            }
            const nextEnd = subtreeEnd(nodes, end);
            // In `rest` the next sibling's subtree starts where this block started.
            const insertAt = index + (nextEnd - end);
            return withParents([...rest.slice(0, insertAt), ...block, ...rest.slice(insertAt)]);
        }
        case 'indent': {
            // Becomes the last child of the sibling above; it already sits right after it.
            if (
                !hierarchical ||
                previousSibling(nodes, index) === -1 ||
                node.depth + 1 + subtreeHeight(nodes, index) > maxDepth
            ) {
                return null;
            }
            return withParents([
                ...nodes.slice(0, index),
                ...block.map((n) => ({ ...n, depth: n.depth + 1 })),
                ...nodes.slice(end),
            ]);
        }
        case 'outdent': {
            // Becomes the sibling right after its parent; later siblings stay with the parent.
            if (node.depth === 0) {
                return null;
            }
            let parentIndex = index - 1;
            while (parentIndex >= 0 && (nodes[parentIndex]?.depth ?? 0) >= node.depth) {
                parentIndex--;
            }
            const parentEnd = subtreeEnd(nodes, parentIndex) - block.length;
            const moved = block.map((n) => ({ ...n, depth: n.depth - 1 }));
            return withParents([...rest.slice(0, parentEnd), ...moved, ...rest.slice(parentEnd)]);
        }
    }
}

/**
 * Drag and drop: `activeId` is dropped where `overId` was, and `depthOffset` (the horizontal
 * drag in indent steps, positive towards deeper) picks its level. The level is kept between what
 * the rows above and below allow, so the result is always a valid tree. Children move with it.
 */
export function dropTerm<T extends TreeNode>(
    nodes: T[],
    activeId: number,
    overId: number,
    depthOffset: number,
    hierarchical: boolean,
    maxDepth = Infinity,
): T[] | null {
    const activeIndex = nodes.findIndex((node) => node.id === activeId);
    if (activeIndex === -1) {
        return null;
    }
    const active = nodes[activeIndex] as T;
    const height = subtreeHeight(nodes, activeIndex);
    const end = subtreeEnd(nodes, activeIndex);
    const block = nodes.slice(activeIndex, end);
    const descendants = new Set(block.slice(1).map((node) => node.id));

    // The dragged row stands for its whole subtree: the others are the rows it can land among.
    const items = nodes.filter((node) => !descendants.has(node.id));
    const from = items.findIndex((node) => node.id === activeId);
    const to = items.findIndex((node) => node.id === overId);
    if (to === -1) {
        return null;
    }
    const reordered = [...items];
    reordered.splice(from, 1);
    reordered.splice(to, 0, active);

    const above = reordered[to - 1];
    const below = reordered[to + 1];
    // The deepest the row may go: under the row above, and its own children within maxDepth.
    const deepest = Math.min(
        hierarchical && above !== undefined ? above.depth + 1 : 0,
        maxDepth - height,
    );
    const minDepth = hierarchical && below !== undefined ? below.depth : 0;
    if (deepest < minDepth || deepest < 0) {
        return null;
    }
    const wanted = active.depth + Math.round(depthOffset);
    const depth = Math.max(minDepth, Math.min(deepest, wanted));
    const shift = depth - active.depth;

    const result = reordered.flatMap((node) =>
        node.id === activeId ? block.map((n) => ({ ...n, depth: n.depth + shift })) : [node],
    );
    return withParents(result);
}

/** The reorder request body: every term with its parent and its place among its siblings. */
export function toOrder(nodes: FlatTerm[]): TermOrderItem[] {
    const next = new Map<number | null, number>();
    return nodes.map((node) => {
        const position = next.get(node.parent_id) ?? 0;
        next.set(node.parent_id, position + 1);
        return { id: node.id, parent_id: node.parent_id, position };
    });
}

/** True when two orders put every term in the same place (nothing to save). */
export function sameOrder(a: FlatTerm[], b: FlatTerm[]): boolean {
    return (
        a.length === b.length &&
        a.every((node, i) => node.id === b[i]?.id && node.parent_id === b[i]?.parent_id)
    );
}
