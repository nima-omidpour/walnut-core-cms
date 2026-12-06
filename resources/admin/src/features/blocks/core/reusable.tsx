import { Link2 } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { plainTextOfBlocks } from '../library-preview';
import { useBlockEditor } from '../context';
import type { BlockEditProps, BlockEditor } from '../registry';

/** Attributes of the `reusable` block (App\Core\Content\Blocks\Types\ReusableBlockType). */
export type ReusableAttrs = { ref: number | null };

/**
 * A reference to a reusable block of the content library (task 3.3). It shows the item's name
 * and a short preview of its text; the blocks themselves are edited in the library.
 */
function ReusableEdit({ block }: BlockEditProps<ReusableAttrs>) {
    const { t } = useTranslation();
    const { library } = useBlockEditor();
    const item = library?.reusableBlocks.find((candidate) => candidate.id === block.attrs.ref);

    if (item === undefined) {
        return (
            <p className="rounded-md border border-dashed border-input bg-muted p-3 text-sm text-muted-foreground">
                {t('blocks.reusable.missing')}
            </p>
        );
    }

    const preview = plainTextOfBlocks(item.content);

    return (
        <div className="space-y-1 rounded-md border bg-muted/50 p-3 text-start">
            <p className="text-sm font-medium">{item.name}</p>
            {preview !== '' && (
                <p className="line-clamp-2 text-sm text-muted-foreground" dir="auto">
                    {preview}
                </p>
            )}
            <p className="text-xs text-muted-foreground">
                {t('blocks.reusable.hint')}{' '}
                <a
                    href="/admin/library"
                    target="_blank"
                    rel="noopener"
                    className="text-highlight-foreground underline"
                >
                    {t('blocks.reusable.open')}
                </a>
            </p>
        </div>
    );
}

export const reusableEditor: BlockEditor<ReusableAttrs> = {
    name: 'reusable',
    labelKey: 'blocks.reusable.label',
    icon: Link2,
    Edit: ReusableEdit,
    // Offered through the picker's "Reusable blocks" group, which sets the reference.
    hidden: true,
};
