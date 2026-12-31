import { useEffect, useRef, useState } from 'react';
import { Outlet, useRouterState } from '@tanstack/react-router';
import { useTranslation } from 'react-i18next';
import { InsideMain } from '../../lib/inside-main';
import type { CurrentUserData } from '../../types/generated';
import { CommandPalette } from './CommandPalette';
import { MobileNav } from './MobileNav';
import { Sidebar } from './Sidebar';
import { TopBar } from './TopBar';

export function AppLayout({ user }: { user: CurrentUserData }) {
    const { t } = useTranslation();
    const [paletteOpen, setPaletteOpen] = useState(false);
    const [menuOpen, setMenuOpen] = useState(false);
    const mainRef = useRef<HTMLElement>(null);
    const pathname = useRouterState({ select: (state) => state.location.pathname });
    const previousPath = useRef(pathname);

    // A new screen does not reload the page, so move focus to it: keyboard and screen-reader users
    // would otherwise stay on the menu link they used (WCAG 2.4.3). The first screen is left alone.
    useEffect(() => {
        if (previousPath.current !== pathname) {
            previousPath.current = pathname;
            mainRef.current?.focus();
        }
    }, [pathname]);

    // Ctrl+K (Cmd+K on a Mac) opens the command search. `code` is the physical key, so it also
    // works with the Persian keyboard layout, where the K key types «ن».
    useEffect(() => {
        function onKeyDown(event: KeyboardEvent) {
            if ((event.ctrlKey || event.metaKey) && event.code === 'KeyK') {
                event.preventDefault();
                setPaletteOpen((open) => !open);
            }
        }
        window.addEventListener('keydown', onKeyDown);
        return () => window.removeEventListener('keydown', onKeyDown);
    }, []);

    return (
        <div className="flex min-h-screen flex-col md:flex-row">
            {/* The first Tab stop: jumps over the menu (WCAG 2.4.1). */}
            <a
                href="#main-content"
                onClick={(event) => {
                    event.preventDefault();
                    mainRef.current?.focus();
                }}
                className="sr-only rounded-lg bg-primary px-4 py-2 text-sm text-primary-foreground focus:not-sr-only focus:fixed focus:start-3 focus:top-3 focus:z-60"
            >
                {t('shell.skipToContent')}
            </a>
            <Sidebar user={user} />
            <div className="flex min-w-0 flex-1 flex-col">
                <TopBar
                    onOpenSearch={() => setPaletteOpen(true)}
                    onOpenMenu={() => setMenuOpen(true)}
                />
                <main
                    id="main-content"
                    ref={mainRef}
                    tabIndex={-1}
                    className="mx-auto w-full max-w-[1180px] flex-1 p-4 focus:outline-none md:p-7"
                >
                    <InsideMain value>
                        <Outlet />
                    </InsideMain>
                </main>
            </div>
            <MobileNav user={user} open={menuOpen} onOpenChange={setMenuOpen} />
            <CommandPalette open={paletteOpen} onOpenChange={setPaletteOpen} user={user} />
        </div>
    );
}
