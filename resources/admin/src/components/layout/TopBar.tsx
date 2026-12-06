import { Menu, Search } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { ThemeToggle } from '../theme-toggle';

export function TopBar({
    onOpenSearch,
    onOpenMenu,
}: {
    onOpenSearch: () => void;
    onOpenMenu: () => void;
}) {
    const { t } = useTranslation();

    return (
        <header className="sticky top-0 z-30 flex items-center gap-2 border-b bg-card px-3 py-2.5 text-card-foreground md:static md:flex-wrap md:gap-3 md:px-7 md:py-3.5">
            <button
                type="button"
                onClick={onOpenMenu}
                aria-label={t('shell.menu')}
                className="flex size-11 shrink-0 items-center justify-center rounded-lg text-secondary-foreground hover:bg-accent hover:text-accent-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none md:hidden"
            >
                <Menu className="size-5" aria-hidden="true" />
            </button>
            <button
                type="button"
                onClick={onOpenSearch}
                aria-keyshortcuts="Control+K"
                className="flex min-h-11 min-w-0 max-w-md flex-1 md:flex-[1_1_280px] items-center gap-2.5 rounded-lg border bg-muted px-3 text-start text-sm text-muted-foreground hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            >
                <Search className="size-[18px]" aria-hidden="true" />
                <span className="flex-1 truncate">{t('shell.search')}</span>
                <kbd
                    dir="ltr"
                    className="hidden rounded-md border bg-card px-1.5 py-0.5 font-sans text-xs text-secondary-foreground md:inline"
                >
                    Ctrl K
                </kbd>
            </button>
            <div className="ms-auto flex shrink-0 items-center gap-2">
                <ThemeToggle />
                <a
                    href="/"
                    className="hidden min-h-11 items-center rounded-lg px-3.5 md:inline-flex text-sm text-secondary-foreground hover:bg-accent hover:text-accent-foreground"
                >
                    {t('shell.viewSite')}
                </a>
            </div>
        </header>
    );
}
