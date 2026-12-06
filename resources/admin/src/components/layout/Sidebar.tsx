import { useQueryClient } from '@tanstack/react-query';
import { Link, useNavigate } from '@tanstack/react-router';
import { LogOut } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { logout } from '../../features/auth/api';
import { useContentTypes } from '../../features/content-types/api';
import type { CurrentUserData } from '../../types/generated';
import { cn } from '../../lib/utils';
import { navKey, visibleNav } from './nav';

/** First letter of a name, for the round avatar and the brand mark. */
function initial(text: string): string {
    return Array.from(text.trim())[0] ?? '?';
}

/**
 * The menu itself: brand, grouped links and the account box. The desktop sidebar and the mobile
 * drawer both render it; `onNavigate` lets the drawer close itself when a link is used.
 */
export function SidebarContent({
    user,
    className,
    onNavigate,
}: {
    user: CurrentUserData;
    className?: string;
    onNavigate?: () => void;
}) {
    const { t } = useTranslation();
    const queryClient = useQueryClient();
    const navigate = useNavigate();
    const contentTypes = useContentTypes(user.permissions.includes('content.view'));
    const groups = visibleNav(user, contentTypes);
    const appName = t('app.name');

    async function signOut() {
        onNavigate?.();
        await logout(queryClient);
        await navigate({ to: '/login' });
    }

    return (
        <nav
            aria-label={t('nav.label')}
            className={cn(
                'flex flex-col gap-5 bg-card px-3.5 py-5 text-card-foreground',
                className,
            )}
        >
            <div className="flex items-center gap-2.5 px-2">
                <span
                    aria-hidden="true"
                    className="flex size-9 items-center justify-center rounded-lg bg-primary text-lg font-bold text-primary-foreground"
                >
                    {initial(appName)}
                </span>
                <span className="flex flex-col leading-snug">
                    <strong className="text-[15px]">{appName}</strong>
                    <a href="/" className="text-xs text-muted-foreground hover:text-foreground">
                        {t('shell.viewSite')}
                    </a>
                </span>
            </div>

            {groups.map((group) => (
                <div key={group.labelKey} className="flex flex-col gap-0.5">
                    <p className="mb-1 px-2.5 text-xs text-muted-foreground">{t(group.labelKey)}</p>
                    <ul className="flex flex-col gap-0.5">
                        {group.items.map((item) => (
                            <li key={navKey(item)}>
                                <Link
                                    to={item.to}
                                    params={item.params as never}
                                    onClick={onNavigate}
                                    activeOptions={{ exact: item.to === '/' }}
                                    className="flex min-h-11 items-center gap-2.5 rounded-lg px-2.5 text-sm text-secondary-foreground hover:bg-accent hover:text-accent-foreground"
                                    activeProps={{
                                        className:
                                            'bg-highlight font-semibold text-highlight-foreground hover:bg-highlight hover:text-highlight-foreground',
                                    }}
                                >
                                    <item.icon className="size-[18px]" aria-hidden="true" />
                                    {item.label ?? t(item.labelKey)}
                                </Link>
                            </li>
                        ))}
                    </ul>
                </div>
            ))}

            <div className="mt-auto flex items-center gap-1 rounded-xl border p-1.5">
                <Link
                    to="/profile"
                    onClick={onNavigate}
                    className="flex min-h-11 min-w-0 flex-1 items-center gap-2.5 rounded-lg px-1.5 hover:bg-accent"
                >
                    <span
                        aria-hidden="true"
                        className="flex size-9 shrink-0 items-center justify-center rounded-full bg-muted font-semibold"
                    >
                        {initial(user.name)}
                    </span>
                    <span className="flex min-w-0 flex-col leading-snug">
                        <span className="truncate text-sm font-semibold">{user.name}</span>
                        <span className="truncate text-xs text-muted-foreground">
                            {user.roles[0] ?? t('profile.title')}
                        </span>
                    </span>
                </Link>
                <button
                    type="button"
                    onClick={() => void signOut()}
                    aria-label={t('auth.logout')}
                    title={t('auth.logout')}
                    className="flex size-11 shrink-0 items-center justify-center rounded-lg text-muted-foreground hover:bg-accent hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                >
                    <LogOut className="size-[18px] rtl:-scale-x-100" aria-hidden="true" />
                </button>
            </div>
        </nav>
    );
}

/** The fixed sidebar of tablets and desktops. Phones use MobileNav instead. */
export function Sidebar({ user }: { user: CurrentUserData }) {
    return (
        <SidebarContent
            user={user}
            className="hidden md:sticky md:top-0 md:flex md:h-screen md:w-60 md:shrink-0 md:self-start md:overflow-y-auto md:border-e"
        />
    );
}
