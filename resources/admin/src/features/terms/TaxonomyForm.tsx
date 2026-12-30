import { useQueryClient } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { z } from 'zod';
import { Form, SubmitButton } from '../../components/form/Form';
import { CheckboxField, InputField } from '../../components/form/FormField';
import { useZodForm } from '../../components/form/use-zod-form';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '../../components/ui/dialog';
import { toast } from '../../components/ui/toaster';
import type { TaxonomyData } from '../../types/generated';
import { createTaxonomy, renameTaxonomy, TAXONOMIES_KEY } from './api';

const nameRule = z
    .string()
    .trim()
    .min(1, 'نام را وارد کنید.')
    .max(100, 'نام بیش از ۱۰۰ نویسه است.');

const createSchema = z.object({
    key: z
        .string()
        .trim()
        .regex(
            /^[a-z][a-z0-9_-]*$/,
            'کلید با حرف کوچک انگلیسی آغاز می‌شود و فقط حرف، عدد، - و _ دارد.',
        )
        .max(50, 'کلید بیش از ۵۰ نویسه است.'),
    name: nameRule,
    hierarchical: z.boolean(),
});

const renameSchema = z.object({ name: nameRule });

export type TaxonomyFormDialogProps = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    /** Undefined to create a taxonomy; otherwise it is renamed. */
    taxonomy?: TaxonomyData;
    onCreated?: (taxonomy: TaxonomyData) => void;
};

export function TaxonomyFormDialog({
    open,
    onOpenChange,
    taxonomy,
    onCreated,
}: TaxonomyFormDialogProps) {
    const { t } = useTranslation();
    const done = () => onOpenChange(false);
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="w-full max-w-md">
                <DialogHeader>
                    <DialogTitle>
                        {taxonomy === undefined
                            ? t('terms.taxonomy.create')
                            : t('terms.taxonomy.rename')}
                    </DialogTitle>
                    <DialogDescription>{t('terms.taxonomy.formDescription')}</DialogDescription>
                </DialogHeader>
                {open &&
                    (taxonomy === undefined ? (
                        <CreateForm
                            onDone={(created) => {
                                onCreated?.(created);
                                done();
                            }}
                        />
                    ) : (
                        <RenameForm taxonomy={taxonomy} onDone={done} />
                    ))}
            </DialogContent>
        </Dialog>
    );
}

function CreateForm({ onDone }: { onDone: (taxonomy: TaxonomyData) => void }) {
    const { t } = useTranslation();
    const queryClient = useQueryClient();
    const form = useZodForm(createSchema, {
        defaultValues: { key: '', name: '', hierarchical: true },
    });

    async function save(values: z.output<typeof createSchema>) {
        const created = await createTaxonomy(values);
        await queryClient.invalidateQueries({ queryKey: TAXONOMIES_KEY });
        toast.success(t('common.saved'));
        onDone(created);
    }

    return (
        <Form form={form} onSubmit={save}>
            <InputField name="name" label={t('terms.taxonomy.name')} required />
            <InputField
                name="key"
                label={t('terms.taxonomy.key')}
                description={t('terms.taxonomy.keyHint')}
                dir="ltr"
                required
            />
            <CheckboxField name="hierarchical" label={t('terms.taxonomy.hierarchical')} />
            <SubmitButton className="w-full">{t('common.save')}</SubmitButton>
        </Form>
    );
}

function RenameForm({ taxonomy, onDone }: { taxonomy: TaxonomyData; onDone: () => void }) {
    const { t } = useTranslation();
    const queryClient = useQueryClient();
    const form = useZodForm(renameSchema, { defaultValues: { name: taxonomy.name } });

    async function save(values: z.output<typeof renameSchema>) {
        await renameTaxonomy(taxonomy.id, values.name);
        await queryClient.invalidateQueries({ queryKey: TAXONOMIES_KEY });
        toast.success(t('common.saved'));
        onDone();
    }

    return (
        <Form form={form} onSubmit={save}>
            <InputField name="name" label={t('terms.taxonomy.name')} required />
            <SubmitButton className="w-full">{t('common.save')}</SubmitButton>
        </Form>
    );
}
