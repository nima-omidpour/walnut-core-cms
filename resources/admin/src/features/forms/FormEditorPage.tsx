import { useQuery, useQueryClient } from '@tanstack/react-query';
import { Link, useNavigate } from '@tanstack/react-router';
import { useTranslation } from 'react-i18next';
import { Form, SubmitButton } from '../../components/form/Form';
import { CheckboxField, InputField } from '../../components/form/FormField';
import { useZodForm } from '../../components/form/use-zod-form';
import { PageHeader } from '../../components/layout/PageHeader';
import { Button } from '../../components/ui/button';
import { toast } from '../../components/ui/toaster';
import type { FormData as FormDefinition } from '../../types/generated';
import { can, useCurrentUser } from '../auth/current-user';
import { UnsavedChangesGuard } from '../entries/UnsavedChangesGuard';
import { formQuery, FORMS_KEY, saveForm } from './api';
import { FieldsDesigner } from './FieldsDesigner';
import {
    customFormSchema,
    moduleFormSchema,
    toInput,
    toValues,
    type EditorValues,
} from './form-schema';
import { TextareaField } from './TextareaField';

/**
 * Designing a form (`/admin/forms/new` and `/admin/forms/{id}`, needs `forms.manage`): its name,
 * fields, wording and who is emailed. A module's form keeps its fields; the rest can change.
 */
export default function FormEditorPage({ formId }: { formId: string }) {
    const { t } = useTranslation();
    const user = useCurrentUser();
    const allowed = can(user, 'forms.manage');
    const id = formId === 'new' ? null : Number(formId);
    const query = useQuery({ ...formQuery(id ?? 0), enabled: allowed && id !== null });

    if (!allowed) {
        return (
            <p role="alert" className="text-sm text-destructive">
                {t('common.forbidden')}
            </p>
        );
    }
    if (id !== null && query.data === undefined) {
        return query.isError ? (
            <p role="alert" className="text-sm text-destructive">
                {t('forms.loadError')}
            </p>
        ) : null;
    }

    return <Editor key={formId} form={id === null ? undefined : query.data} />;
}

function Editor({ form }: { form: FormDefinition | undefined }) {
    const { t } = useTranslation();
    const queryClient = useQueryClient();
    const navigate = useNavigate();
    const registered = form?.registered === true;
    // A module's fields are not edited, so they are not checked either.
    const schema = (registered ? moduleFormSchema : customFormSchema) as typeof customFormSchema;
    const editor = useZodForm(schema, { defaultValues: toValues(form) });

    async function save(values: EditorValues) {
        const saved = await saveForm(form?.id ?? null, toInput(values, form));
        await queryClient.invalidateQueries({ queryKey: FORMS_KEY });
        toast.success(t('forms.saved'));
        if (form === undefined) {
            await navigate({
                to: '/forms/$formId',
                params: { formId: String(saved.id) },
                // Everything is saved, but this screen still counts as changed.
                ignoreBlocker: true,
            });
        } else {
            // What was just saved is what later changes are compared with.
            editor.reset(editor.getValues());
        }
    }

    return (
        <>
            <PageHeader
                title={form === undefined ? t('forms.create') : form.name}
                description={t('forms.editor.description')}
                actions={
                    <Button variant="outline" asChild>
                        <Link to="/forms">{t('forms.back')}</Link>
                    </Button>
                }
            />
            <Form form={editor} onSubmit={save} className="max-w-3xl space-y-6">
                <InputField name="name" label={t('forms.name')} required />

                {registered ? (
                    <section aria-labelledby="form-fields" className="space-y-2">
                        <h2 id="form-fields" className="text-lg font-semibold">
                            {t('forms.editor.fields')}
                        </h2>
                        <p className="text-sm text-muted-foreground">
                            {t('forms.editor.fixedFields')}
                        </p>
                        <ul className="divide-y rounded-lg border bg-card">
                            {form.fields.map((field) => (
                                <li
                                    key={field.name}
                                    className="flex flex-wrap items-center gap-2 p-3 text-sm"
                                >
                                    <span className="font-medium">{field.label}</span>
                                    <span className="rounded-full bg-muted px-2 py-0.5 text-xs">
                                        {t(`forms.types.${field.type}`)}
                                    </span>
                                    {field.required && (
                                        <span className="text-xs text-muted-foreground">
                                            {t('forms.editor.required')}
                                        </span>
                                    )}
                                </li>
                            ))}
                        </ul>
                    </section>
                ) : (
                    <FieldsDesigner />
                )}

                <section aria-labelledby="form-settings" className="space-y-4">
                    <h2 id="form-settings" className="text-lg font-semibold">
                        {t('forms.editor.settings')}
                    </h2>
                    <TextareaField
                        name="settings.notify"
                        label={t('forms.editor.notify')}
                        description={t('forms.editor.notifyHint')}
                        rows={2}
                        dir="ltr"
                    />
                    <InputField
                        name="settings.submit_label"
                        label={t('forms.editor.submitLabel')}
                        description={t('forms.editor.defaultHint')}
                    />
                    <TextareaField
                        name="settings.success_message"
                        label={t('forms.editor.successMessage')}
                        description={t('forms.editor.defaultHint')}
                        rows={2}
                    />
                    <CheckboxField
                        name="settings.captcha"
                        label={t('forms.editor.captcha')}
                        description={t('forms.editor.captchaHint')}
                    />
                </section>

                <SubmitButton>{t('common.save')}</SubmitButton>
            </Form>
            <UnsavedChangesGuard when={editor.formState.isDirty} />
        </>
    );
}
