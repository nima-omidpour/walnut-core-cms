import { Link } from '@tanstack/react-router';
import { useTranslation } from 'react-i18next';
import type { CurrentUserData } from '../../types/generated';
import { visibleNav } from './nav';

export function Sidebar({ user }: { user: CurrentUserData }) {
    const { t } = useTranslation();
    const groups = visibleNav(user);

    return (
        <nav
            aria-label={t('nav.label')}
            className="w-60 shrink-0 border-e bg-card p-4 text-card-foreground"
        >
            <p className="mb-6 text-lg font-bold">{t('app.name')}</p>
            {groups.map((group) => (
                <div key={group.labelKey} className="mb-4">
                    <p className="mb-1 px-2 text-xs text-muted-foreground">{t(group.labelKey)}</p>
                    <ul>
                        {group.items.map((item) => (
                            <li key={item.to}>
                                <Link
                                    to={item.to}
                                    activeOptions={{ exact: item.to === '/' }}
                                    className="block rounded-md px-2 py-1.5 hover:bg-accent hover:text-accent-foreground"
                                    activeProps={{
                                        className: 'bg-accent font-semibold text-accent-foreground',
                                    }}
                                >
                                    {t(item.labelKey)}
                                </Link>
                            </li>
                        ))}
                    </ul>
                </div>
            ))}
        </nav>
    );
}
