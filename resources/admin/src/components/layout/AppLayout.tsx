import { Outlet } from '@tanstack/react-router';
import type { CurrentUserData } from '../../types/generated';
import { Sidebar } from './Sidebar';
import { TopBar } from './TopBar';

export function AppLayout({ user }: { user: CurrentUserData }) {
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
