import { useState, type FormEvent } from 'react';
import { Link } from '@tanstack/react-router';
import { useTranslation } from 'react-i18next';
import { Button } from '../components/ui/button';
import { Input } from '../components/ui/input';
import { authErrorMessage, requestPasswordReset } from '../features/auth/api';
import { displayDigits } from '../lib/digits';
import { useDocumentTitle } from '../lib/use-document-title';

/** Asks for a password reset link by email. The answer is the same for every address. */
export default function ForgotPasswordPage() {
    const { t, i18n } = useTranslation();
    const [error, setError] = useState<string | null>(null);
    const [pending, setPending] = useState(false);
    const [sent, setSent] = useState(false);

    useDocumentTitle(t('auth.forgotTitle'));

    async function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        const form = new FormData(event.currentTarget);
        setPending(true);
        setError(null);
        try {
            await requestPasswordReset(String(form.get('email') ?? '').trim());
            setSent(true);
        } catch (caught) {
            setError(authErrorMessage(caught) ?? t('auth.forgotFailed'));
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
                <h1 className="text-xl font-bold">{t('auth.forgotTitle')}</h1>
                {sent ? (
                    <p role="status" className="text-sm text-muted-foreground">
                        {t('auth.forgotSent')}
                    </p>
                ) : (
                    <>
                        <p className="text-sm text-muted-foreground">
                            {t('auth.forgotDescription')}
                        </p>
                        <label className="block space-y-1 text-sm">
                            <span>{t('users.email')}</span>
                            <Input
                                name="email"
                                type="email"
                                autoComplete="email"
                                autoFocus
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
                            {t('auth.forgotSubmit')}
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
