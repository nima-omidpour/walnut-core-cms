import { newBlockId } from './schema';
import type { BlockNode } from './types';

/**
 * Pure changes to a list of blocks, for the editor's toolbar, shortcuts and drag and drop.
 * Each returns a new list and leaves the input unchanged.
 */

/** Moves the block with this id by `offset` places (−1: up, 1: down); unchanged at an edge. */
export function moveBlock(blocks: readonly BlockNode[], id: string, offset: number): BlockNode[] {
    const from = blocks.findIndex((block) => block.id === id);
    const to = from + offset;
    if (from === -1 || to < 0 || to >= blocks.length) {
        return [...blocks];
    }

    return moveIndex(blocks, from, to);
}

/** Moves the block at `from` to `to` (as drag and drop reports it). */
export function moveIndex(blocks: readonly BlockNode[], from: number, to: number): BlockNode[] {
    const result = [...blocks];
    const [moved] = result.splice(from, 1);
    if (moved !== undefined) {
        result.splice(to, 0, moved);
    }

    return result;
}

/** A deep copy with new ids for the block and everything inside it. */
export function cloneWithNewIds(block: BlockNode): BlockNode {
    const copy: BlockNode = { ...block, id: newBlockId(), attrs: structuredClone(block.attrs) };
    if (block.children !== undefined) {
        copy.children = block.children.map(cloneWithNewIds);
    }

    return copy;
}

/** Inserts a copy of the block right after it; returns the list and the copy's id. */
export function duplicateBlock(
    blocks: readonly BlockNode[],
    id: string,
): { blocks: BlockNode[]; id: string | null } {
    const index = blocks.findIndex((block) => block.id === id);
    if (index === -1) {
        return { blocks: [...blocks], id: null };
    }
    const copy = cloneWithNewIds(blocks[index]!);
    const result = [...blocks];
    result.splice(index + 1, 0, copy);

    return { blocks: result, id: copy.id };
}

/** Removes the block; returns the list and the id of the block to focus next (the one before, else after). */
export function removeBlock(
    blocks: readonly BlockNode[],
    id: string,
): { blocks: BlockNode[]; focus: string | null } {
    const index = blocks.findIndex((block) => block.id === id);
    if (index === -1) {
        return { blocks: [...blocks], focus: null };
    }
    const result = blocks.filter((block) => block.id !== id);

    return { blocks: result, focus: (result[index - 1] ?? result[index])?.id ?? null };
}

/** Inserts a block after the one with `afterId`, or at the end when it is null or missing. */
export function insertBlock(
    blocks: readonly BlockNode[],
    block: BlockNode,
    afterId: string | null,
): BlockNode[] {
    const index = afterId === null ? -1 : blocks.findIndex((b) => b.id === afterId);
    const result = [...blocks];
    result.splice(index === -1 ? result.length : index + 1, 0, block);

    return result;
}

/** Replaces the block with this id. */
export function replaceBlock(
    blocks: readonly BlockNode[],
    id: string,
    block: BlockNode,
): BlockNode[] {
    return blocks.map((current) => (current.id === id ? block : current));
}

/** Applies an update to the block with this id. */
export function updateBlock(
    blocks: readonly BlockNode[],
    id: string,
    update: (block: BlockNode) => BlockNode,
): BlockNode[] {
    return blocks.map((current) => (current.id === id ? update(current) : current));
}
