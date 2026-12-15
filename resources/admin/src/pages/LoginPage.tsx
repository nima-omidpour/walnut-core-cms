import { useState, type FormEvent } from 'react';
import { isAxiosError } from 'axios';
import { useQueryClient } from '@tanstack/react-query';
import { Link, useNavigate } from '@tanstack/react-router';
import { useTranslation } from 'react-i18next';
import { Button } from '../components/ui/button';
import { Checkbox } from '../components/ui/checkbox';
import { Input } from '../components/ui/input';
import { login, passTwoFactorChallenge } from '../features/auth/api';
import { toLatinDigits } from '../lib/digits';
import type { ApiError } from '../types/api';
import { useDocumentTitle } from '../lib/use-document-title';

/** The server's message for a failed request (it never reveals whether the account exists). */
function errorMessage(caught: unknown): string | undefined {
    if (!isAxiosError<ApiError>(caught)) {
        return undefined;
    }
    const data = caught.response?.data;
    const fieldError = data?.errors === undefined ? undefined : Object.values(data.errors)[0]?.[0];
    return fieldError ?? data?.message;
}

export default function LoginPage() {
    const { t } = useTranslation();
    const queryClient = useQueryClient();
    const navigate = useNavigate();
    const [error, setError] = useState<string | null>(null);
    const [pending, setPending] = useState(false);
    // The password was right and the account has two-factor on: ask for a code.
    const [challenge, setChallenge] = useState(false);
    const [useRecovery, setUseRecovery] = useState(false);

    async function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        const form = new FormData(event.currentTarget);
        setPending(true);
        setError(null);
        try {
            const user = await login(queryClient, {
                login: String(form.get('login') ?? ''),
                password: String(form.get('password') ?? ''),
            });
            if (user === null) {
                setChallenge(true);
                return;
            }
            await navigate({ to: '/' });
        } catch (caught) {
            setError(errorMessage(caught) ?? t('auth.failed'));
        } finally {
            setPending(false);
        }
    }

    async function submitCode(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        const form = new FormData(event.currentTarget);
        const value = toLatinDigits(String(form.get('code') ?? '')).trim();
        setPending(true);
        setError(null);
        try {
            await passTwoFactorChallenge(queryClient, {
                ...(useRecovery ? { recovery_code: value } : { code: value.replace(/\s/g, '') }),
                trust_device: form.get('trust_device') === 'on',
            });
            await navigate({ to: '/' });
        } catch (caught) {
            setError(errorMessage(caught) ?? t('twoFactor.failed'));
        } finally {
            setPending(false);
        }
    }

    function startOver() {
        setChallenge(false);
        setUseRecovery(false);
        setError(null);
    }

    useDocumentTitle(challenge ? t('twoFactor.challengeTitle') : t('auth.title'));

    const formClass =
        'w-full max-w-sm space-y-4 rounded-lg border bg-card p-6 text-card-foreground';

    return (
        <main className="flex min-h-screen items-center justify-center p-6">
            {challenge ? (
                <form key="code" onSubmit={(event) => void submitCode(event)} className={formClass}>
                    <h1 className="text-xl font-bold">{t('twoFactor.challengeTitle')}</h1>
                    <p className="text-sm text-muted-foreground">
                        {useRecovery
                            ? t('twoFactor.challengeRecovery')
                            : t('twoFactor.challengeCode')}
                    </p>
                    <label className="block space-y-1 text-sm">
                        <span>
                            {useRecovery ? t('twoFactor.recoveryCode') : t('twoFactor.code')}
                        </span>
                        <Input
                            key={useRecovery ? 'recovery' : 'code'}
                            name="code"
                            autoFocus
                            required
                            dir="ltr"
                            maxLength={useRecovery ? 50 : 20}
                            {...(useRecovery
                                ? { autoComplete: 'off', className: 'text-center font-mono' }
                                : {
                                      inputMode: 'numeric' as const,
                                      autoComplete: 'one-time-code',
                                      className: 'text-center font-mono text-lg tracking-widest',
                                  })}
                        />
                    </label>
                    <label className="flex items-center gap-2 text-sm">
                        <Checkbox name="trust_device" />
                        {t('twoFactor.trustDevice')}
                    </label>
                    {error !== null && (
                        <p role="alert" className="text-sm text-destructive">
                            {error}
                        </p>
                    )}
                    <Button type="submit" disabled={pending} className="w-full">
                        {t('twoFactor.verify')}
                    </Button>
                    <div className="flex flex-wrap justify-between gap-2">
                        <Button
                            type="button"
                            variant="ghost"
                            onClick={() => {
                                setUseRecovery(!useRecovery);
                                setError(null);
                            }}
                        >
                            {useRecovery ? t('twoFactor.useApp') : t('twoFactor.useRecovery')}
                        </Button>
                        <Button type="button" variant="ghost" onClick={startOver}>
                            {t('twoFactor.startOver')}
                        </Button>
                    </div>
                </form>
            ) : (
                <form key="password" onSubmit={(event) => void submit(event)} className={formClass}>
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
                    <Link
                        to="/forgot-password"
                        className="block text-center text-sm text-primary underline"
                    >
                        {t('auth.forgotLink')}
                    </Link>
                </form>
            )}
        </main>
    );
}
