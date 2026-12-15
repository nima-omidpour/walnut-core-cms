import { useState, type FormEvent } from 'react';
import { Link, useNavigate } from '@tanstack/react-router';
import { useTranslation } from 'react-i18next';
import { Button } from '../components/ui/button';
import { Input } from '../components/ui/input';
import { authErrorMessage, resetPassword } from '../features/auth/api';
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
        <main className="flex min-h-screen items-center justify-center p-6">
            <form
                onSubmit={(event) => void submit(event)}
                className="w-full max-w-sm space-y-4 rounded-lg border bg-card p-6 text-card-foreground"
            >
                <h1 className="text-xl font-bold">{t('auth.resetTitle')}</h1>
                {linkIsBroken ? (
                    <>
                        <p role="alert" className="text-sm text-destructive">
                            {t('auth.resetBrokenLink')}
                        </p>
                        <Link
                            to="/forgot-password"
                            className="block text-center text-sm text-primary underline"
                        >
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
                            <Input
                                name="password"
                                type="password"
                                autoComplete="new-password"
                                autoFocus
                                required
                                dir="ltr"
                                className="text-start"
                            />
                            <span className="block text-xs text-muted-foreground">
                                {t('users.passwordHint')}
                            </span>
                        </label>
                        <label className="block space-y-1 text-sm">
                            <span>{t('auth.resetConfirmPassword')}</span>
                            <Input
                                name="password_confirmation"
                                type="password"
                                autoComplete="new-password"
                                required
                                dir="ltr"
                                className="text-start"
                            />
                        </label>
                        {error !== null && (
                            <p role="alert" className="text-sm text-destructive">
                                {displayDigits(error, i18n.language)}
                            </p>
                        )}
                        <Button type="submit" disabled={pending} className="w-full">
                            {t('auth.resetSubmit')}
                        </Button>
                    </>
                )}
                <Link to="/login" className="block text-center text-sm text-primary underline">
                    {t('auth.backToLogin')}
                </Link>
            </form>
        </main>
    );
}
