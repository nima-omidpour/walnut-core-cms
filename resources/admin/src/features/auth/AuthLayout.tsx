import { ArrowRight } from 'lucide-react';
import type { ReactNode } from 'react';
import { useTranslation } from 'react-i18next';
import { ThemeToggle } from '../../components/theme-toggle';
import { siteName } from '../../lib/site';
import { cn } from '../../lib/utils';
import { loginLook, lookStyle } from './login-look';

/**
 * The page around the sign-in, forgotten-password and new-password forms (task 4.7): the form
 * with the site's logo on one side, and a picture or the accent colour with a welcome text on the
 * other. Its look comes from the "login" settings. On a phone the picture is a band on top.
 */
export function AuthLayout({ title, children }: { title: string; children: ReactNode }) {
    const { t } = useTranslation();
    const look = loginLook();
    const name = siteName();
    const { logo, background } = look;
    const hasWelcome = look.title !== null || look.text !== null;

    return (
        <main
            style={lookStyle(look)}
            className={cn(
                'flex min-h-screen flex-col bg-background text-foreground lg:grid lg:grid-cols-[minmax(26rem,2fr)_3fr]',
                look.dark && 'dark',
            )}
        >
            <section
                aria-label={t('auth.welcome')}
                className={cn(
                    'relative isolate flex flex-col justify-end overflow-hidden bg-[#0c0c0e] text-white lg:order-last lg:min-h-screen',
                    background === null && !hasWelcome ? 'max-lg:hidden' : 'max-lg:min-h-48',
                )}
            >
                {background !== null ? (
                    <img
                        src={background.url}
                        srcSet={background.srcset ?? undefined}
                        sizes="(min-width: 1024px) 60vw, 100vw"
                        alt=""
                        className="absolute inset-0 -z-20 size-full object-cover"
                    />
                ) : (
                    <div aria-hidden="true" className="absolute inset-0 -z-20 bg-primary">
                        <div className="size-full bg-[repeating-radial-gradient(circle_at_100%_0%,transparent_0_4.5rem,rgb(255_255_255/0.12)_4.5rem_calc(4.5rem+1px))]" />
                    </div>
                )}
                {/* Keeps white text readable on any picture or colour. */}
                <div
                    aria-hidden="true"
                    className="absolute inset-0 -z-10 bg-linear-to-t from-black/85 via-black/35 to-black/10"
                />
                <div className="max-w-2xl space-y-3 p-6 lg:p-12">
                    <div aria-hidden="true" className="h-1 w-12 bg-primary" />
                    <p className="text-xl leading-snug font-bold text-balance lg:text-4xl lg:leading-tight">
                        {look.title ?? name}
                    </p>
                    {look.text !== null && (
                        <p className="text-sm leading-7 whitespace-pre-line text-white/85 lg:text-base lg:leading-8">
                            {look.text}
                        </p>
                    )}
                </div>
            </section>

            <div className="flex flex-1 flex-col px-6 py-4">
                <div className="flex min-h-11 items-center justify-between gap-2">
                    <a
                        href="/"
                        className="inline-flex min-h-11 items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    >
                        <ArrowRight className="size-4 ltr:rotate-180" aria-hidden="true" />
                        {t('auth.backToSite')}
                    </a>
                    {!look.dark && <ThemeToggle />}
                </div>
                <div className="m-auto w-full max-w-sm space-y-8 py-8">
                    <div className="space-y-6">
                        {logo !== null ? (
                            <img
                                src={logo.url}
                                width={logo.width ?? undefined}
                                height={logo.height ?? undefined}
                                alt={name}
                                className="h-16 w-auto max-w-full object-contain"
                            />
                        ) : (
                            name !== '' && (
                                <p className="flex items-center gap-3 font-semibold">
                                    <span
                                        aria-hidden="true"
                                        className="flex size-11 items-center justify-center rounded-lg bg-primary text-lg font-bold text-primary-foreground"
                                    >
                                        {name.charAt(0)}
                                    </span>
                                    {name}
                                </p>
                            )
                        )}
                        <h1 className="text-2xl font-bold">{title}</h1>
                    </div>
                    {children}
                </div>
            </div>
        </main>
    );
}
