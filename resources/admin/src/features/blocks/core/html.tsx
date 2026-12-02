import { CodeXml } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { TextField } from '../FieldMessage';
import type { BlockEditProps, BlockEditor } from '../registry';

/** Attributes of the `html` block (App\Core\Content\Blocks\Types\HtmlBlock). */
export type HtmlAttrs = { html: string };

/** Code is edited as plain text, left to right, never previewed in the admin. */
function HtmlEdit({ block, onChange, errors }: BlockEditProps<HtmlAttrs>) {
    const { t } = useTranslation();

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
