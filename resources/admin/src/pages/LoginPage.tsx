import { useState, type FormEvent } from 'react';
import { isAxiosError } from 'axios';
import { useQueryClient } from '@tanstack/react-query';
import { useNavigate } from '@tanstack/react-router';
import { useTranslation } from 'react-i18next';
import { Button } from '../components/ui/button';
import { Input } from '../components/ui/input';
import { login } from '../features/auth/api';
import type { ApiError } from '../types/api';

export default function LoginPage() {
    const { t } = useTranslation();
    const queryClient = useQueryClient();
    const navigate = useNavigate();
    const [error, setError] = useState<string | null>(null);
    const [pending, setPending] = useState(false);

    async function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        const form = new FormData(event.currentTarget);
        setPending(true);
        setError(null);
        try {
            await login(queryClient, {
                login: String(form.get('login') ?? ''),
                password: String(form.get('password') ?? ''),
            });
            await navigate({ to: '/' });
        } catch (caught) {
            // The server's message never reveals whether the account exists.
            const message = isAxiosError<ApiError>(caught)
                ? caught.response?.data.message
                : undefined;
            setError(message ?? t('auth.failed'));
        } finally {
            setPending(false);
        }
    }

    return (
        <div className="flex min-h-screen items-center justify-center p-6">
            <form
                onSubmit={(event) => void submit(event)}
                className="w-full max-w-sm space-y-4 rounded-lg border bg-card p-6 text-card-foreground"
            >
                <h1 className="text-xl font-bold">{t('auth.title')}</h1>
                <label className="block space-y-1 text-sm">
                    <span>{t('auth.identifier')}</span>
                    <Input
                        name="login"
                        autoComplete="username"
                        required
                        dir="ltr"
                        className="text-start"
                    />
                </label>
                <label className="block space-y-1 text-sm">
                    <span>{t('auth.password')}</span>
                    <Input
                        name="password"
                        type="password"
                        autoComplete="current-password"
                        required
                        dir="ltr"
                        className="text-start"
                    />
                </label>
                {error !== null && (
                    <p role="alert" className="text-sm text-destructive">
                        {error}
                    </p>
                )}
                <Button type="submit" disabled={pending} className="w-full">
                    {t('auth.submit')}
                </Button>
            </form>
        </div>
    );
}
