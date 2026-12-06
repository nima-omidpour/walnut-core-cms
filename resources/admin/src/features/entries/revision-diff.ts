import type { BlockNode } from '../blocks/types';

/** A block with its place in the tree: container blocks are listed, then their children. */
export type FlatBlock = {
    id: string;
    type: string;
    attrs: Record<string, unknown>;
    depth: number;
};

export type BlockDiffStatus = 'same' | 'changed' | 'onlyRevision' | 'onlyCurrent';

/** One row of the side-by-side compare: the revision's block on one side, the current on the other. */
export type BlockDiffRow = {
    status: BlockDiffStatus;
    revision: FlatBlock | null;
    current: FlatBlock | null;
    /** Names of the attributes that differ (all of them for a block that exists on one side only). */
    changedKeys: string[];
};

export function flattenBlocks(blocks: readonly BlockNode[], depth = 0): FlatBlock[] {
    return blocks.flatMap((block) => [
        { id: block.id, type: block.type, attrs: block.attrs, depth },
        ...flattenBlocks(block.children ?? [], depth + 1),
    ]);
}

/** JSON with sorted keys, so two equal values give equal text whatever the key order. */
export function stableJson(value: unknown): string {
    return JSON.stringify(value, (_key, item: unknown) => {
        if (typeof item === 'object' && item !== null && !Array.isArray(item)) {
            return Object.fromEntries(
                Object.entries(item as Record<string, unknown>).sort(([a], [b]) =>
                    a < b ? -1 : a > b ? 1 : 0,
                ),
            );
        }
        return item;
    });
}

function changedKeys(a: FlatBlock, b: FlatBlock): string[] {
    const keys = new Set([...Object.keys(a.attrs), ...Object.keys(b.attrs)]);
    return [...keys].filter((key) => stableJson(a.attrs[key]) !== stableJson(b.attrs[key]));
}

/**
 * Lines the blocks of a revision up with the blocks of the current version. Blocks are matched
 * by their id (stable across saves, ADR 0007); the longest run of ids in the same order stays
 * side by side, and the rest is shown as present on one side only. A block moved to another
 * place therefore shows once as removed and once as added.
 */
export function diffBlocks(
    revision: readonly BlockNode[],
    current: readonly BlockNode[],
): BlockDiffRow[] {
    const a = flattenBlocks(revision);
    const b = flattenBlocks(current);

    // Longest common subsequence of ids: lengths[i][j] is for a[i..] and b[j..].
    const lengths: number[][] = Array.from({ length: a.length + 1 }, () =>
        new Array<number>(b.length + 1).fill(0),
    );
    for (let i = a.length - 1; i >= 0; i--) {
        for (let j = b.length - 1; j >= 0; j--) {
            lengths[i]![j] =
                a[i]!.id === b[j]!.id
                    ? lengths[i + 1]![j + 1]! + 1
                    : Math.max(lengths[i + 1]![j]!, lengths[i]![j + 1]!);
        }
    }

    const rows: BlockDiffRow[] = [];
    let i = 0;
    let j = 0;
    while (i < a.length || j < b.length) {
        const left = a[i];
        const right = b[j];
        if (left !== undefined && right !== undefined && left.id === right.id) {
            const keys = changedKeys(left, right);
            rows.push({
                status: left.type !== right.type || keys.length > 0 ? 'changed' : 'same',
                revision: left,
                current: right,
                changedKeys: keys,
            });
            i++;
            j++;
        } else if (
            left !== undefined &&
            (right === undefined || lengths[i + 1]![j]! >= lengths[i]![j + 1]!)
        ) {
            rows.push({
                status: 'onlyRevision',
                revision: left,
                current: null,
                changedKeys: Object.keys(left.attrs),
            });
            i++;
        } else if (right !== undefined) {
            rows.push({
                status: 'onlyCurrent',
                revision: null,
                current: right,
                changedKeys: Object.keys(right.attrs),
            });
            j++;
        }
    }
    return rows;
}

/** A block attribute as plain text for the compare: rich text becomes its text, lists JSON. */
export function describeValue(value: unknown): string {
    if (value === null || value === undefined || value === '') {
        return '—';
    }
    if (typeof value === 'string') {
        return value;
    }
    if (typeof value === 'number' || typeof value === 'boolean') {
        return String(value);
    }
    if (Array.isArray(value) && value.every(isInlineNode)) {
        return value.map((node) => (node.type === 'text' ? node.text : '\n')).join('');
    }
    const json = JSON.stringify(value);
    return json.length > 300 ? `${json.slice(0, 300)}…` : json;
}

function isInlineNode(
    node: unknown,
): node is { type: 'text'; text: string } | { type: 'hardBreak' } {
    if (typeof node !== 'object' || node === null) {
        return false;
    }
    const { type, text } = node as { type?: unknown; text?: unknown };
    return type === 'hardBreak' || (type === 'text' && typeof text === 'string');
}
