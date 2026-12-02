import { Search } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { ThemeToggle } from '../theme-toggle';

export function TopBar({ onOpenSearch }: { onOpenSearch: () => void }) {
    const { t } = useTranslation();

    return (
        <header className="flex flex-wrap items-center gap-3 border-b bg-card px-7 py-3.5 text-card-foreground">
            <button
                type="button"
                onClick={onOpenSearch}
                aria-keyshortcuts="Control+K"
                className="flex min-h-11 max-w-md flex-[1_1_280px] items-center gap-2.5 rounded-lg border bg-muted px-3 text-start text-sm text-muted-foreground hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            >
                <Search className="size-[18px]" aria-hidden="true" />
                <span className="flex-1">{t('shell.search')}</span>
                <kbd
                    dir="ltr"
                    className="rounded-md border bg-card px-1.5 py-0.5 font-sans text-xs text-secondary-foreground"
                >
                    Ctrl K
                </kbd>
            </button>
            <div className="ms-auto flex items-center gap-2">
                <ThemeToggle />
                <a
                    href="/"
                    className="inline-flex min-h-11 items-center rounded-lg px-3.5 text-sm text-secondary-foreground hover:bg-accent hover:text-accent-foreground"
                >
                    {t('shell.viewSite')}
                </a>
            </div>
        </header>
    );
}
