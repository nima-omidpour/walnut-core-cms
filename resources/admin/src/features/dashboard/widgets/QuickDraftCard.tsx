import { useQueryClient } from '@tanstack/react-query';
import { useNavigate } from '@tanstack/react-router';
import { useTranslation } from 'react-i18next';
import { z } from 'zod';
import { Form, SubmitButton } from '../../../components/form/Form';
import { FormField, InputField } from '../../../components/form/FormField';
import { useZodForm } from '../../../components/form/use-zod-form';
import { toast } from '../../../components/ui/toaster';
import { newBlockId } from '../../blocks/schema';
import type { BlockNode, RichText } from '../../blocks/types';
import { createEntry } from '../../entries/api';
import { DASHBOARD_KEY } from '../api';
import { DashboardCard } from './DashboardCard';

const schema = z.object({
    title: z.string().trim().min(1, 'عنوان را وارد کنید.').max(190, 'عنوان بیش از حد طولانی است.'),
    text: z.string().max(10000, 'متن بیش از حد طولانی است.'),
});

type FormValues = z.output<typeof schema>;

/** The text as one paragraph block: lines become hard breaks. */
function paragraph(text: string): BlockNode[] {
    const lines = text.trim().split(/\r?\n/);
    if (lines.join('').trim() === '') {
        return [];
    }
    const nodes: RichText = [];
    lines.forEach((line, index) => {
        if (index > 0) {
            nodes.push({ type: 'hardBreak' });
        }
        if (line !== '') {
            nodes.push({ type: 'text', text: line });
        }
    });
    return [{ id: newBlockId(), type: 'paragraph', v: 1, attrs: { text: nodes } }];
}

/** "Quick draft": a title and a few lines become a draft post; the editor finishes it later. */
export function QuickDraftCard() {
    const { t } = useTranslation();
    const queryClient = useQueryClient();
    const navigate = useNavigate();
    const form = useZodForm(schema, { defaultValues: { title: '', text: '' } });

    async function save(values: FormValues) {
        const entry = await createEntry('post', {
            title: values.title,
            slug: null,
            excerpt: null,
            content: paragraph(values.text),
            fields: null,
            terms: [],
            seo: {
                title: null,
                description: null,
                canonical: null,
                robots: null,
                og_image_id: null,
            },
        });
        form.reset();
        await Promise.all([
            queryClient.invalidateQueries({ queryKey: DASHBOARD_KEY }),
            queryClient.invalidateQueries({ queryKey: ['entries'] }),
        ]);
        toast.success(t('dashboard.quick.saved'), {
            action: {
                label: t('dashboard.quick.open'),
                onClick: () =>
                    void navigate({
                        to: '/entries/$entryId',
                        params: { entryId: String(entry.id) },
                    }),
            },
        });
    }

    return (
        <DashboardCard title={t('dashboard.quick.title')}>
            <Form form={form} onSubmit={save}>
                <InputField name="title" label={t('dashboard.quick.titleLabel')} required />
                <FormField name="text" label={t('dashboard.quick.textLabel')}>
                    {({ value, ...field }) => (
                        <textarea
                            {...field}
                            rows={4}
                            dir={typeof value === 'string' && value !== '' ? 'auto' : undefined}
                            placeholder={t('dashboard.quick.textPlaceholder')}
                            className="w-full rounded-md border border-input bg-card px-3 py-2 text-sm placeholder:text-muted-foreground focus-visible:outline-2 focus-visible:outline-ring"
                            value={typeof value === 'string' ? value : ''}
                        />
                    )}
                </FormField>
                <SubmitButton variant="outline">{t('dashboard.quick.save')}</SubmitButton>
            </Form>
        </DashboardCard>
    );
}
