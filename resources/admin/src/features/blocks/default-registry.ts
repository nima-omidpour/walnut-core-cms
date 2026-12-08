import { buttonEditor } from './core/button';
import { columnEditor, columnsEditor } from './core/columns';
import { ctaEditor } from './core/cta';
import { dividerEditor } from './core/divider';
import { faqEditor } from './core/faq';
import { formEditor } from './core/form';
import { galleryEditor } from './core/gallery';
import { headingEditor } from './core/heading';
import { htmlEditor } from './core/html';
import { imageEditor } from './core/image';
import { paragraphEditor } from './core/paragraph';
import { quoteEditor } from './core/quote';
import { reusableEditor } from './core/reusable';
import { videoEditor } from './core/video';
import { BlockRegistry } from './registry';

/** Registers the editors of the core blocks (the server's ContentServiceProvider::CORE_BLOCKS, FormBlock). */
export function registerCoreBlockEditors(registry: BlockRegistry): BlockRegistry {
    registry.register(paragraphEditor);
    registry.register(headingEditor);
    registry.register(imageEditor);
    registry.register(galleryEditor);
    registry.register(videoEditor);
    registry.register(buttonEditor);
    registry.register(columnsEditor);
    registry.register(columnEditor);
    registry.register(quoteEditor);
    registry.register(htmlEditor);
    registry.register(faqEditor);
    registry.register(ctaEditor);
    registry.register(dividerEditor);
    registry.register(reusableEditor);
    registry.register(formEditor);

    return registry;
}

/** The admin's block editors. Admin modules add theirs with `blockRegistry.register(...)`. */
export const blockRegistry = registerCoreBlockEditors(new BlockRegistry());
