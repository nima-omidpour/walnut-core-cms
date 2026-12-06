import { useEffect, useState } from 'react';
import { Outlet } from '@tanstack/react-router';
import type { CurrentUserData } from '../../types/generated';
import { CommandPalette } from './CommandPalette';
import { MobileNav } from './MobileNav';
import { Sidebar } from './Sidebar';
import { TopBar } from './TopBar';

export function AppLayout({ user }: { user: CurrentUserData }) {
    const [paletteOpen, setPaletteOpen] = useState(false);
    const [menuOpen, setMenuOpen] = useState(false);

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
                <TopBar
                    onOpenSearch={() => setPaletteOpen(true)}
                    onOpenMenu={() => setMenuOpen(true)}
                />
                <main className="mx-auto w-full max-w-[1180px] flex-1 p-4 md:p-7">
                    <Outlet />
                </main>
            </div>
            <MobileNav user={user} open={menuOpen} onOpenChange={setMenuOpen} />
            <CommandPalette open={paletteOpen} onOpenChange={setPaletteOpen} user={user} />
        </div>
    );
}
