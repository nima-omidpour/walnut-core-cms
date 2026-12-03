import { CodeXml } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { useCanEdit } from '../context';
import { TextField } from '../FieldMessage';
import type { BlockEditProps, BlockEditor } from '../registry';

/** Attributes of the `html` block (App\Core\Content\Blocks\Types\HtmlBlock). */
export type HtmlAttrs = { html: string };

/**
 * Code is edited as plain text, left to right, never previewed in the admin. Without
 * `content.html` the code is shown read-only: the block stays on the page unchanged.
 */
function HtmlEdit({ block, definition, onChange, errors }: BlockEditProps<HtmlAttrs>) {
    const { t } = useTranslation();
    const canEdit = useCanEdit()(definition);

    if (!canEdit) {
        return (
            <div className="space-y-2">
                <p className="text-sm text-muted-foreground">{t('blocks.html.readOnly')}</p>
                <pre
                    dir="ltr"
                    className="max-h-60 overflow-auto rounded-md border border-input bg-muted p-3 font-mono text-xs"
                >
                    {block.attrs.html}
                </pre>
            </div>
        );
    }

    return (
        <TextField
            label={t('blocks.html.code')}
            value={block.attrs.html}
            hint={t('blocks.html.hint')}
            placeholder="<div>…</div>"
            dir="ltr"
            multiline
            className="font-mono text-xs"
            error={errors.html}
            onChange={(html) => onChange({ html })}
        />
    );
}

export const htmlEditor: BlockEditor<HtmlAttrs> = {
    name: 'html',
    labelKey: 'blocks.html.label',
    icon: CodeXml,
    Edit: HtmlEdit,
};
