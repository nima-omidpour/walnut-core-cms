import { buttonEditor } from './core/button';
import { headingEditor } from './core/heading';
import { BlockRegistry } from './registry';

/** Registers the editors of the core blocks (the server's ContentServiceProvider::CORE_BLOCKS). */
export function registerCoreBlockEditors(registry: BlockRegistry): BlockRegistry {
    registry.register(headingEditor);
    registry.register(buttonEditor);

    return registry;
}

/** The admin's block editors. Admin modules add theirs with `blockRegistry.register(...)`. */
export const blockRegistry = registerCoreBlockEditors(new BlockRegistry());
