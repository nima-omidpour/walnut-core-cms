import { useEffect, useState } from 'react';
import { Outlet } from '@tanstack/react-router';
import { setLanguage } from '../../i18n';
import type { CurrentUserData } from '../../types/generated';
import { CommandPalette } from './CommandPalette';
import { Sidebar } from './Sidebar';
import { TopBar } from './TopBar';

export function AppLayout({ user }: { user: CurrentUserData }) {
    const [paletteOpen, setPaletteOpen] = useState(false);

    // The account's language wins once signed in; unsupported locales are ignored.
    useEffect(() => {
        void setLanguage(user.locale);
    }, [user.locale]);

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
            <Sidebar user={user} />
            <div className="flex min-w-0 flex-1 flex-col">
                <TopBar onOpenSearch={() => setPaletteOpen(true)} />
                <main className="mx-auto w-full max-w-[1180px] flex-1 p-7">
                    <Outlet />
                </main>
            </div>
            <CommandPalette open={paletteOpen} onOpenChange={setPaletteOpen} user={user} />
        </div>
    );
}
