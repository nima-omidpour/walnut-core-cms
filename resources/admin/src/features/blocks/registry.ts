import type { ComponentType } from 'react';
import type { LucideIcon } from 'lucide-react';
import type { BlockTypeData } from '../../types/generated';
import type { BlockAttrs, BlockNode, FieldError } from './types';

/**
 * The React half of the block registry contract (ADR 0007).
 *
 * The server owns what a block is: its name, version, fields and checks (GET /blocks). The
 * admin owns how it is edited: an editor registered here under the same name. A block the
 * server lists but nobody registered here is edited with the generic form built from its
 * fields, so a module can add blocks with PHP alone; a block the server does not list is
 * shown as unavailable and kept unchanged.
 */
export type BlockEditProps<A extends BlockAttrs = BlockAttrs> = {
    block: BlockNode<A>;
    definition: BlockTypeData;
    /** Merges the changed fields into the block's attributes. */
    onChange: (patch: Partial<A>) => void;
    /** Changes the block's inner blocks (container blocks such as columns). */
    onChildrenChange: (update: (children: BlockNode[]) => BlockNode[]) => void;
    /** The first problem with each field, by field name. */
    errors: Partial<Record<keyof A & string, FieldError>>;
    /** Writing flow, set when the block is in a list: Enter in its main text adds a paragraph after it. */
    onEnter?: () => void;
    /** Writing flow: Backspace in its empty main text removes it. */
    onDeleteEmpty?: () => void;
};

export type BlockEditor<A extends BlockAttrs = BlockAttrs> = {
    /** The server's block type name. */
    name: string;
    /** i18n key of the block's name; the server's label is used without one. */
    labelKey?: string;
    icon?: LucideIcon;
    Edit: ComponentType<BlockEditProps<A>>;
    /**
     * Makes a new block when the defaults are not enough (columns start with their columns).
     * Receives the block with default attributes and every block type.
     */
    create?: (block: BlockNode<A>, definitions: ReadonlyMap<string, BlockTypeData>) => BlockNode<A>;
    /** Hidden from the block picker (blocks that only exist inside another, such as a column). */
    hidden?: boolean;
};

/** Same rule as the server's BlockRegistry::NAME_PATTERN. */
export const BLOCK_NAME_PATTERN =
    /^[a-z][a-z0-9]*(?:-[a-z0-9]+)*(?:\/[a-z][a-z0-9]*(?:-[a-z0-9]+)*)?$/;

export class DuplicateBlockEditorError extends Error {
    constructor(name: string) {
        super(`A block editor named "${name}" is already registered.`);
        this.name = 'DuplicateBlockEditorError';
    }
}

export class BlockRegistry {
    private readonly editors = new Map<string, BlockEditor>();

    /** Adds an editor. A name can be registered once; the first registration stays. */
    register<A extends BlockAttrs>(editor: BlockEditor<A>): void {
        if (!BLOCK_NAME_PATTERN.test(editor.name)) {
            throw new Error(`"${editor.name}" is not a valid block name.`);
        }
        if (this.editors.has(editor.name)) {
            throw new DuplicateBlockEditorError(editor.name);
        }
        // Each editor only ever receives blocks of its own type, so its attributes are A.
        this.editors.set(editor.name, editor as unknown as BlockEditor);
    }

    has(name: string): boolean {
        return this.editors.has(name);
    }

    get(name: string): BlockEditor | undefined {
        return this.editors.get(name);
    }

    /** Registered names, in registration order. */
    names(): string[] {
        return [...this.editors.keys()];
    }
}
