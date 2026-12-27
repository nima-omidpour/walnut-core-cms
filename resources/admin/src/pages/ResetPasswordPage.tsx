import { useState, type FormEvent } from 'react';
import { Link, useNavigate } from '@tanstack/react-router';
import { useTranslation } from 'react-i18next';
import { Button } from '../components/ui/button';
import { AuthLayout } from '../features/auth/AuthLayout';
import { authLinkClass } from '../features/auth/auth-link';
import { authErrorMessage, resetPassword } from '../features/auth/api';
import { PasswordInput } from '../features/auth/PasswordInput';
import { displayDigits } from '../lib/digits';
import { useDocumentTitle } from '../lib/use-document-title';

/** Same minimum as the server's PasswordPolicy::MIN_LENGTH (docs/07). */
const PASSWORD_MIN_LENGTH = 12;

type Props = { token: string; email: string };

/** Sets a new password. The token and email come from the link in the reset email. */
export default function ResetPasswordPage({ token, email }: Props) {
    const { t, i18n } = useTranslation();
    const navigate = useNavigate();
    const [error, setError] = useState<string | null>(null);
    const [pending, setPending] = useState(false);
    const [done, setDone] = useState(false);
    const linkIsBroken = token === '' || email === '';

    useDocumentTitle(t('auth.resetTitle'));

    async function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        const form = new FormData(event.currentTarget);
        const password = String(form.get('password') ?? '');
        const confirmation = String(form.get('password_confirmation') ?? '');

        if (password.length < PASSWORD_MIN_LENGTH) {
            setError(t('auth.resetTooShort', { min: PASSWORD_MIN_LENGTH }));
            return;
        }
        if (password !== confirmation) {
            setError(t('auth.resetMismatch'));
            return;
        }

        setPending(true);
        setError(null);
        try {
            await resetPassword({
                token,
                email,
                password,
                password_confirmation: confirmation,
            });
            setDone(true);
            // A moment to read the message, then on to sign in.
            window.setTimeout(() => void navigate({ to: '/login' }), 2500);
        } catch (caught) {
            setError(authErrorMessage(caught) ?? t('auth.resetFailed'));
        } finally {
            setPending(false);
        }
    }

    return (
        <AuthLayout title={t('auth.resetTitle')}>
            <form onSubmit={(event) => void submit(event)} className="space-y-5">
                {linkIsBroken ? (
                    <>
                        <p role="alert" className="text-sm text-destructive">
                            {t('auth.resetBrokenLink')}
                        </p>
                        <Link to="/forgot-password" className={authLinkClass}>
                            {t('auth.forgotTitle')}
                        </Link>
                    </>
                ) : done ? (
                    <p role="status" className="text-sm text-muted-foreground">
                        {t('auth.resetDone')}
                    </p>
                ) : (
                    <>
                        <p className="text-sm text-muted-foreground" dir="ltr">
                            {email}
                        </p>
                        <label className="block space-y-1 text-sm">
                            <span>{t('auth.resetNewPassword')}</span>
                            <PasswordInput
                                name="password"
                                autoComplete="new-password"
                                autoFocus
                                required
                            />
                            <span className="block text-xs text-muted-foreground">
                                {t('users.passwordHint')}
                            </span>
                        </label>
                        <label className="block space-y-1 text-sm">
                            <span>{t('auth.resetConfirmPassword')}</span>
                            <PasswordInput
                                name="password_confirmation"
                                autoComplete="new-password"
                                required
                            />
                        </label>
                        {error !== null && (
                            <p role="alert" className="text-sm text-destructive">
                                {displayDigits(error, i18n.language)}
                            </p>
                        )}
                        <Button type="submit" size="lg" disabled={pending} className="w-full">
                            {t('auth.resetSubmit')}
                        </Button>
                    </>
                )}
                <p className="pt-1 text-center">
                    <Link to="/login" className={authLinkClass}>
                        {t('auth.backToLogin')}
                    </Link>
                </p>
            </form>
        </AuthLayout>
    );
}
