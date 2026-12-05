import { Link } from '@tanstack/react-router';
import { useTranslation } from 'react-i18next';

const TAB =
    'inline-flex h-11 items-center rounded-md px-4 text-sm font-medium text-muted-foreground hover:bg-accent hover:text-accent-foreground';
const ACTIVE = 'bg-card text-foreground shadow-sm';

/** Switches between the redirects and the 404 log; each has its own address and table state. */
export function RedirectsTabs() {
    const { t } = useTranslation();
    return (
        <nav
            aria-label={t('redirects.tabsLabel')}
            className="mb-4 inline-flex gap-1 rounded-lg bg-muted p-1"
        >
            <Link
                to="/redirects"
                className={TAB}
                activeOptions={{ exact: true, includeSearch: false }}
                activeProps={{ className: ACTIVE, 'aria-current': 'page' }}
            >
                {t('redirects.tabs.redirects')}
            </Link>
            <Link
                to="/redirects/not-found"
                className={TAB}
                activeOptions={{ includeSearch: false }}
                activeProps={{ className: ACTIVE, 'aria-current': 'page' }}
            >
                {t('redirects.tabs.notFound')}
            </Link>
        </nav>
    );
}
