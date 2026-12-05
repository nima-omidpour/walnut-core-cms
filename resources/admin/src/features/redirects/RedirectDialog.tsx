import { useQueryClient } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { z } from 'zod';
import { Form, SubmitButton } from '../../components/form/Form';
import { InputField, SelectField } from '../../components/form/FormField';
import { useZodForm } from '../../components/form/use-zod-form';
import { toast } from '../../components/ui/toaster';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '../../components/ui/dialog';
import type { RedirectData } from '../../types/generated';
import {
    createRedirect,
    isRedirectTarget,
    NOT_FOUND_KEY,
    REDIRECTS_KEY,
    STATUS_CODES,
    updateRedirect,
    type RedirectStatus,
} from './api';

/** Validation messages are Persian, like the other admin forms; the server checks paths fully. */
const redirectSchema = z.object({
    from_path: z
        .string()
        .trim()
        .min(1, 'نشانی مبدأ را وارد کنید.')
        .refine(
            (value) => value.startsWith('/') || /^https?:\/\//i.test(value),
            'مسیری از همین سایت وارد کنید، مثل /old-page.',
        ),
    to_path: z
        .string()
        .trim()
        .min(1, 'نشانی مقصد را وارد کنید.')
        .refine(isRedirectTarget, 'مسیری که با / شروع شود یا نشانی‌ای با https:// وارد کنید.'),
    status_code: z.enum(['301', '302']),
});

type FormValues = z.output<typeof redirectSchema>;

/**
 * Creates or edits a redirect. From the 404 log it opens with the logged path as "from"; saving
 * then also removes that path from the log (the server does it).
 */
export function RedirectDialog({
    open,
    redirect,
    initialFrom,
    onClose,
}: {
    open: boolean;
    /** Undefined creates a new redirect. */
    redirect?: RedirectData;
    initialFrom?: string;
    onClose: () => void;
}) {
    const { t } = useTranslation();
    return (
        <Dialog open={open} onOpenChange={(next) => !next && onClose()}>
            <DialogContent className="w-full max-w-lg">
                <DialogHeader>
                    <DialogTitle>
                        {redirect === undefined ? t('redirects.create') : t('redirects.edit')}
                    </DialogTitle>
                    <DialogDescription>{t('redirects.dialogDescription')}</DialogDescription>
                </DialogHeader>
                {open && (
                    <RedirectForm redirect={redirect} initialFrom={initialFrom} onDone={onClose} />
                )}
            </DialogContent>
        </Dialog>
    );
}

function RedirectForm({
    redirect,
    initialFrom,
    onDone,
}: {
    redirect?: RedirectData;
    initialFrom?: string;
    onDone: () => void;
}) {
    const { t } = useTranslation();
    const queryClient = useQueryClient();
    const form = useZodForm(redirectSchema, {
        defaultValues: {
            from_path: redirect?.from_path ?? initialFrom ?? '',
            to_path: redirect?.to_path ?? '',
            status_code: String(redirect?.status_code ?? 301) as '301' | '302',
        },
    });

    async function save(values: FormValues) {
        const input = {
            from_path: values.from_path,
            to_path: values.to_path,
            status_code: Number(values.status_code) as RedirectStatus,
        };
        if (redirect === undefined) {
            await createRedirect(input);
        } else {
            await updateRedirect(redirect.id, input);
        }
        await Promise.all([
            queryClient.invalidateQueries({ queryKey: [REDIRECTS_KEY] }),
            queryClient.invalidateQueries({ queryKey: [NOT_FOUND_KEY] }),
        ]);
        toast.success(t('redirects.saved'));
        onDone();
    }

    return (
        <Form form={form} onSubmit={save}>
            <InputField
                name="from_path"
                label={t('redirects.from')}
                description={t('redirects.fromHint')}
                dir="ltr"
                required
            />
            <InputField
                name="to_path"
                label={t('redirects.to')}
                description={t('redirects.toHint')}
                dir="ltr"
                required
            />
            <SelectField
                name="status_code"
                label={t('redirects.status')}
                options={STATUS_CODES.map((code) => ({
                    value: String(code),
                    label: t(`redirects.statuses.${code}`),
                }))}
            />
            <SubmitButton className="w-full">{t('common.save')}</SubmitButton>
        </Form>
    );
}
