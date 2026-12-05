import { useQuery, useQueryClient } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { z } from 'zod';
import { Form, SubmitButton } from '../../components/form/Form';
import { FormField, InputField, SelectField } from '../../components/form/FormField';
import { useZodForm } from '../../components/form/use-zod-form';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '../../components/ui/dialog';
import { isSafeUrl } from '../../lib/safe-url';
import type { TaxonomyData, TermData } from '../../types/generated';
import { createTerm, ROBOTS, TAXONOMIES_KEY, termQuery, updateTerm, type TermInput } from './api';
import { subtreeIds, type FlatTerm } from './tree';

const NO_PARENT = 'none';
const DEFAULT_ROBOTS = 'default';

/** A canonical address is a full http(s) URL (the server checks `url:http,https` too). */
function safeHttpUrl(value: string): boolean {
    return /^https?:\/\/[^\s/?#]/i.test(value) && isSafeUrl(value);
}

export const termSchema = z.object({
    name: z.string().trim().min(1, 'نام را وارد کنید.').max(190, 'نام بیش از ۱۹۰ نویسه است.'),
    slug: z.string().trim().max(190, 'نامک بیش از ۱۹۰ نویسه است.'),
    description: z.string().trim().max(2000, 'توضیح بیش از ۲۰۰۰ نویسه است.'),
    parent_id: z.string(),
    seo: z.object({
        title: z.string().trim().max(190, 'عنوان سئو بیش از ۱۹۰ نویسه است.'),
        description: z.string().trim().max(500, 'توضیح سئو بیش از ۵۰۰ نویسه است.'),
        canonical: z
            .string()
            .trim()
            .max(2048, 'نشانی بیش از ۲۰۴۸ نویسه است.')
            .refine(
                (value) => value === '' || safeHttpUrl(value),
                'نشانی باید با http یا https آغاز شود.',
            ),
        robots: z.string(),
    }),
});

type FormValues = z.output<typeof termSchema>;

/** The form's values as the API body: empty text means "not set". */
export function termInput(values: FormValues, hierarchical: boolean): TermInput {
    const orNull = (value: string) => (value === '' ? null : value);
    const input: TermInput = {
        name: values.name,
        slug: orNull(values.slug),
        description: orNull(values.description),
        seo: {
            title: orNull(values.seo.title),
            description: orNull(values.seo.description),
            canonical: orNull(values.seo.canonical),
            robots: values.seo.robots === DEFAULT_ROBOTS ? null : values.seo.robots,
        },
    };
    if (hierarchical) {
        input.parent_id = values.parent_id === NO_PARENT ? null : Number(values.parent_id);
    }
    return input;
}

export type TermFormDialogProps = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    taxonomy: TaxonomyData;
    /** The taxonomy's terms in tree order, for the parent list. */
    nodes: FlatTerm[];
    /** Undefined to add a term. */
    termId?: number;
};

export function TermFormDialog({
    open,
    onOpenChange,
    taxonomy,
    nodes,
    termId,
}: TermFormDialogProps) {
    const { t } = useTranslation();
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-h-[90vh] w-full max-w-xl overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>
                        {termId === undefined ? t('terms.create') : t('terms.editTitle')}
                    </DialogTitle>
                    <DialogDescription>{taxonomy.name}</DialogDescription>
                </DialogHeader>
                {open &&
                    (termId === undefined ? (
                        <TermFormBody
                            taxonomy={taxonomy}
                            nodes={nodes}
                            onDone={() => onOpenChange(false)}
                        />
                    ) : (
                        <LoadedTermForm
                            termId={termId}
                            taxonomy={taxonomy}
                            nodes={nodes}
                            onDone={() => onOpenChange(false)}
                        />
                    ))}
            </DialogContent>
        </Dialog>
    );
}

function LoadedTermForm({
    termId,
    ...props
}: {
    termId: number;
    taxonomy: TaxonomyData;
    nodes: FlatTerm[];
    onDone: () => void;
}) {
    const { t } = useTranslation();
    const term = useQuery(termQuery(termId));
    if (term.isError) {
        return (
            <p role="alert" className="text-sm text-destructive">
                {t('form.unexpected')}
            </p>
        );
    }
    if (term.data === undefined) {
        return (
            <p role="status" className="text-sm text-muted-foreground">
                {t('table.loading')}
            </p>
        );
    }
    return <TermFormBody {...props} term={term.data} />;
}

function TermFormBody({
    taxonomy,
    nodes,
    term,
    onDone,
}: {
    taxonomy: TaxonomyData;
    nodes: FlatTerm[];
    term?: TermData;
    onDone: () => void;
}) {
    const { t } = useTranslation();
    const queryClient = useQueryClient();

    const form = useZodForm(termSchema, {
        defaultValues: {
            name: term?.name ?? '',
            slug: term?.slug ?? '',
            description: term?.description ?? '',
            parent_id: term?.parent_id == null ? NO_PARENT : String(term.parent_id),
            seo: {
                title: term?.seo.title ?? '',
                description: term?.seo.description ?? '',
                canonical: term?.seo.canonical ?? '',
                robots: term?.seo.robots ?? DEFAULT_ROBOTS,
            },
        },
    });

    // A term cannot sit under itself or one of its own children.
    const excluded = term === undefined ? new Set<number>() : subtreeIds(nodes, term.id);
    const parentOptions = [
        { value: NO_PARENT, label: t('terms.noParent') },
        ...nodes
            .filter((node) => !excluded.has(node.id))
            .map((node) => ({
                value: String(node.id),
                label: `${'— '.repeat(node.depth)}${node.name}`,
            })),
    ];
    const robotsOptions = [
        { value: DEFAULT_ROBOTS, label: t('terms.robots.default') },
        ...ROBOTS.map((value) => ({ value, label: t(`terms.robots.${value.replace(',', '_')}`) })),
    ];

    async function save(values: FormValues) {
        const input = termInput(values, taxonomy.hierarchical);
        if (term === undefined) {
            await createTerm(taxonomy.id, input);
        } else {
            await updateTerm(term.id, input);
            queryClient.removeQueries({ queryKey: ['terms', term.id] });
        }
        await queryClient.invalidateQueries({ queryKey: TAXONOMIES_KEY });
        onDone();
    }

    return (
        <Form form={form} onSubmit={save}>
            <InputField name="name" label={t('terms.name')} required />
            <InputField
                name="slug"
                label={t('terms.slug')}
                description={t('terms.slugHint')}
                dir="ltr"
            />
            <FormField name="description" label={t('terms.description')}>
                {({ value, ...field }) => (
                    <textarea
                        {...field}
                        rows={3}
                        value={typeof value === 'string' ? value : ''}
                        className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                    />
                )}
            </FormField>
            {taxonomy.hierarchical && (
                <SelectField name="parent_id" label={t('terms.parent')} options={parentOptions} />
            )}
            <fieldset className="space-y-4 rounded-md border p-4">
                <legend className="px-1 text-sm font-medium">{t('terms.seo.title')}</legend>
                <InputField name="seo.title" label={t('terms.seo.metaTitle')} />
                <FormField name="seo.description" label={t('terms.seo.metaDescription')}>
                    {({ value, ...field }) => (
                        <textarea
                            {...field}
                            rows={2}
                            value={typeof value === 'string' ? value : ''}
                            className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                        />
                    )}
                </FormField>
                <InputField name="seo.canonical" label={t('terms.seo.canonical')} dir="ltr" />
                <SelectField
                    name="seo.robots"
                    label={t('terms.seo.robots')}
                    options={robotsOptions}
                />
            </fieldset>
            <SubmitButton className="w-full">{t('common.save')}</SubmitButton>
        </Form>
    );
}
