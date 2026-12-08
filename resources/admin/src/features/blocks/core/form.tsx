import { useQuery } from '@tanstack/react-query';
import { ClipboardList } from 'lucide-react';
import { useId } from 'react';
import { useTranslation } from 'react-i18next';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '../../../components/ui/select';
import { formChoicesQuery } from '../../forms/api';
import type { BlockEditProps, BlockEditor } from '../registry';

/** Attributes of the `form` block (App\Core\Forms\Blocks\FormBlock). */
export type FormAttrs = { form_id: number | null };

/** Which form the page shows. The form itself is designed on the Forms screen. */
function FormBlockEdit({ block, onChange }: BlockEditProps<FormAttrs>) {
    const { t } = useTranslation();
    const id = useId();
    const query = useQuery({ ...formChoicesQuery, retry: false });
    const choices = query.data ?? [];
    const chosen = block.attrs.form_id;
    const missing = query.isSuccess && chosen !== null && !choices.some((c) => c.id === chosen);

    return (
        <div className="space-y-2 rounded-md border bg-muted/50 p-3 text-start">
            <label htmlFor={id} className="block text-sm font-medium">
                {t('blocks.form.choose')}
            </label>
            <Select
                value={chosen === null || missing ? '' : String(chosen)}
                onValueChange={(value) => onChange({ form_id: Number(value) })}
            >
                <SelectTrigger id={id}>
                    <SelectValue placeholder={t('blocks.form.none')} />
                </SelectTrigger>
                <SelectContent>
                    {choices.map((choice) => (
                        <SelectItem key={choice.id} value={String(choice.id)}>
                            {choice.name}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
            {missing && <p className="text-sm text-destructive">{t('blocks.form.missing')}</p>}
            <p className="text-xs text-muted-foreground">
                <a
                    href="/admin/forms"
                    target="_blank"
                    rel="noopener"
                    className="text-highlight-foreground underline"
                >
                    {t('blocks.form.open')}
                </a>
            </p>
        </div>
    );
}

export const formEditor: BlockEditor<FormAttrs> = {
    name: 'form',
    labelKey: 'blocks.form.label',
    icon: ClipboardList,
    Edit: FormBlockEdit,
};
