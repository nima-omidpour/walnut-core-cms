import { useState } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { ExternalLink } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { serverMessage } from '../../components/form/server-errors';
import { PageHeader } from '../../components/layout/PageHeader';
import { Button } from '../../components/ui/button';
import { toast } from '../../components/ui/toaster';
import { displayDigits } from '../../lib/digits';
import { cn } from '../../lib/utils';
import type { ThemeData } from '../../types/generated';
import { can, useCurrentUser } from '../auth/current-user';
import { activateTheme, appearanceQuery } from './api';
import { ThemeSettingsForm } from './ThemeSettingsForm';

/** Choose the public site's theme and edit its settings (task 3.8, `themes.manage`). */
export default function AppearancePage() {
    const { t } = useTranslation();
    const user = useCurrentUser();
    const allowed = can(user, 'themes.manage');
    const queryClient = useQueryClient();
    const appearance = useQuery({ ...appearanceQuery, enabled: allowed });
    const [activating, setActivating] = useState<string | null>(null);

    async function activate(slug: string) {
        setActivating(slug);
        try {
            queryClient.setQueryData(appearanceQuery.queryKey, await activateTheme(slug));
            toast.success(t('appearance.activated'));
        } catch (caught) {
            toast.error(serverMessage(caught) ?? t('appearance.failed'));
        } finally {
            setActivating(null);
        }
    }

    if (!allowed) {
        return (
            <p role="alert" className="text-sm text-destructive">
                {t('common.forbidden')}
            </p>
        );
    }

    return (
        <>
            <PageHeader
                title={t('appearance.title')}
                description={t('appearance.description')}
                actions={
                    <Button asChild variant="outline">
                        <a href="/" target="_blank" rel="noopener noreferrer">
                            <ExternalLink className="size-[18px]" aria-hidden="true" />
                            {t('appearance.viewSite')}
                        </a>
                    </Button>
                }
            />

            {appearance.isPending && (
                <p role="status" className="text-sm text-muted-foreground">
                    {t('table.loading')}
                </p>
            )}
            {appearance.isError && (
                <p role="alert" className="text-sm text-destructive">
                    {t('appearance.loadError')}
                </p>
            )}

            {appearance.data !== undefined && (
                <div className="space-y-8">
                    {appearance.data.problems.length > 0 && (
                        <div
                            role="alert"
                            className="space-y-1 rounded-lg border border-destructive/50 bg-destructive/10 p-4 text-sm"
                        >
                            <p className="font-medium">{t('appearance.fallback')}</p>
                            {appearance.data.problems.map((problem) => (
                                <p key={problem} dir="ltr" className="text-start">
                                    {problem}
                                </p>
                            ))}
                        </div>
                    )}

                    <section aria-labelledby="themes-title" className="space-y-3">
                        <h2 id="themes-title" className="text-lg font-bold">
                            {t('appearance.themes')}
                        </h2>
                        <ul className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            {appearance.data.themes.map((theme) => (
                                <ThemeCard
                                    key={theme.slug}
                                    theme={theme}
                                    busy={activating !== null}
                                    onActivate={() => void activate(theme.slug)}
                                />
                            ))}
                        </ul>
                    </section>

                    {appearance.data.active !== null && (
                        <section
                            aria-labelledby="theme-settings-title"
                            className="max-w-xl space-y-4 rounded-xl border bg-card p-6"
                        >
                            <h2 id="theme-settings-title" className="text-lg font-bold">
                                {t('appearance.settings')}
                            </h2>
                            {appearance.data.settings.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    {t('appearance.noSettings')}
                                </p>
                            ) : (
                                // Keyed so unsaved edits do not follow a theme switch.
                                <ThemeSettingsForm
                                    key={appearance.data.active}
                                    theme={appearance.data.active}
                                    settings={appearance.data.settings}
                                />
                            )}
                        </section>
                    )}
                </div>
            )}
        </>
    );
}

function ThemeCard({
    theme,
    busy,
    onActivate,
}: {
    theme: ThemeData;
    busy: boolean;
    onActivate: () => void;
}) {
    const { t, i18n } = useTranslation();
    const broken = theme.problems.length > 0;

    return (
        <li
            className={cn(
                'flex flex-col gap-2 rounded-xl border bg-card p-4',
                theme.active && 'border-primary ring-1 ring-primary',
            )}
        >
            <div className="flex items-start justify-between gap-2">
                <h3 className="font-medium">{theme.name}</h3>
                {theme.active && (
                    <span className="rounded-full bg-primary px-2 py-0.5 text-xs text-primary-foreground">
                        {t('appearance.active')}
                    </span>
                )}
            </div>
            <p className="text-xs text-muted-foreground">
                <span dir="ltr">{theme.slug}</span>
                {theme.version !== null && <> · {displayDigits(theme.version, i18n.language)}</>}
                {theme.parent !== null && (
                    <> · {t('appearance.childOf', { parent: theme.parent })}</>
                )}
            </p>
            {theme.description !== null && <p className="text-sm">{theme.description}</p>}
            {broken && (
                <ul dir="ltr" className="text-start text-xs text-destructive">
                    {theme.problems.map((problem) => (
                        <li key={problem}>{problem}</li>
                    ))}
                </ul>
            )}
            {!theme.active && (
                <Button
                    variant="outline"
                    size="sm"
                    className="mt-auto self-start"
                    disabled={broken || busy}
                    onClick={onActivate}
                >
                    {t('appearance.activate')}
                </Button>
            )}
        </li>
    );
}
