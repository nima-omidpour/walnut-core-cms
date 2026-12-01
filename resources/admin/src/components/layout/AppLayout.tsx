import { useEffect } from 'react';
import { Outlet } from '@tanstack/react-router';
import { setLanguage } from '../../i18n';
import type { CurrentUserData } from '../../types/generated';
import { Sidebar } from './Sidebar';
import { TopBar } from './TopBar';

export function AppLayout({ user }: { user: CurrentUserData }) {
    // The account's language wins once signed in; unsupported locales are ignored.
    useEffect(() => {
        void setLanguage(user.locale);
    }, [user.locale]);

    return (
        <div className="flex min-h-screen">
            <Sidebar user={user} />
            <div className="flex min-w-0 flex-1 flex-col">
                <TopBar user={user} />
                <main className="flex-1 p-6">
                    <Outlet />
                </main>
            </div>
        </div>
    );
}
