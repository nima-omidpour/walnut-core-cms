import { useTranslation } from 'react-i18next';
import { z } from 'zod';
import { Form, SubmitButton } from '../../components/form/Form';
import { InputField } from '../../components/form/FormField';
import { useZodForm } from '../../components/form/use-zod-form';
import { DialogDescription, DialogHeader, DialogTitle } from '../../components/ui/dialog';
import { http } from '../../lib/http';

/** The body of the password dialog: asks for the password, confirms it with the server, then reports back. */
export default function ConfirmPasswordForm({ onDone }: { onDone: (confirmed: boolean) => void }) {
    const { t } = useTranslation();
    const form = useZodForm(z.object({ password: z.string().min(1, t('auth.passwordRequired')) }), {
        defaultValues: { password: '' },
    });

    return (
        <>
            <DialogHeader>
                <DialogTitle>{t('auth.confirmTitle')}</DialogTitle>
                <DialogDescription>{t('auth.confirmDescription')}</DialogDescription>
            </DialogHeader>
            <Form
                form={form}
                onSubmit={async ({ password }) => {
                    // A wrong password comes back as a 422 on the field, mapped by Form.
                    await http.post('/admin/confirm-password', { password });
                    onDone(true);
                }}
            >
                <InputField
                    name="password"
                    label={t('auth.password')}
                    type="password"
                    autoComplete="current-password"
                    dir="ltr"
                    required
                />
                <SubmitButton className="w-full">{t('auth.confirm')}</SubmitButton>
            </Form>
        </>
    );
}
