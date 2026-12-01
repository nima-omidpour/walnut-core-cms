import { useState, type FormEvent } from 'react';
import { isAxiosError } from 'axios';
import { useQueryClient } from '@tanstack/react-query';
import { useNavigate } from '@tanstack/react-router';
import { login } from '../features/auth/api';
import type { ApiError } from '../types/api';

export default function LoginPage() {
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
            setError(message ?? 'ورود انجام نشد. دوباره تلاش کنید.');
        } finally {
            setPending(false);
        }
    }

    return (
        <div className="flex min-h-screen items-center justify-center p-6">
            <form
                onSubmit={(event) => void submit(event)}
                className="bg-surface w-full max-w-sm space-y-4 rounded border border-line p-6"
            >
                <h1 className="text-xl font-bold">ورود به پنل مدیریت</h1>
                <label className="block text-sm">
                    ایمیل یا شماره موبایل
                    <input
                        name="login"
                        autoComplete="username"
                        required
                        className="mt-1 block w-full rounded border border-line bg-transparent px-3 py-2"
                    />
                </label>
                <label className="block text-sm">
                    گذرواژه
                    <input
                        name="password"
                        type="password"
                        autoComplete="current-password"
                        required
                        className="mt-1 block w-full rounded border border-line bg-transparent px-3 py-2"
                    />
                </label>
                {error !== null && (
                    <p role="alert" className="text-sm text-red-600">
                        {error}
                    </p>
                )}
                <button
                    type="submit"
                    disabled={pending}
                    className="w-full rounded bg-black px-3 py-2 text-white disabled:opacity-50 dark:bg-white dark:text-black"
                >
                    ورود
                </button>
            </form>
        </div>
    );
}
