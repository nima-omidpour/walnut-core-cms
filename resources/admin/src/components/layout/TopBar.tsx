import { useQueryClient } from '@tanstack/react-query';
import { useNavigate } from '@tanstack/react-router';
import { logout } from '../../features/auth/api';
import type { CurrentUserData } from '../../types/generated';

export function TopBar({ user }: { user: CurrentUserData }) {
    const queryClient = useQueryClient();
    const navigate = useNavigate();

    async function signOut() {
        await logout(queryClient);
        await navigate({ to: '/login' });
    }

    return (
        <header className="bg-surface flex items-center justify-between border-b border-line px-6 py-3">
            <span className="text-muted text-sm">{user.name}</span>
            <button
                type="button"
                onClick={() => void signOut()}
                className="rounded px-3 py-1 text-sm hover:bg-black/5 dark:hover:bg-white/10"
            >
                خروج
            </button>
        </header>
    );
}
