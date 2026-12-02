import { useQueryClient } from '@tanstack/react-query';
import { Link, useNavigate } from '@tanstack/react-router';
import { useTranslation } from 'react-i18next';
import { logout } from '../../features/auth/api';
import type { CurrentUserData } from '../../types/generated';
import { ThemeToggle } from '../theme-toggle';
import { Button } from '../ui/button';

export function TopBar({ user }: { user: CurrentUserData }) {
    const { t } = useTranslation();
    const queryClient = useQueryClient();
    const navigate = useNavigate();

    async function signOut() {
        await logout(queryClient);
        await navigate({ to: '/login' });
    }

    return (
        <header className="flex items-center justify-between border-b bg-card px-6 py-3 text-card-foreground">
            <Link to="/profile" className="text-sm text-muted-foreground hover:text-foreground">
                {user.name}
            </Link>
            <div className="flex items-center gap-2">
                <ThemeToggle />
                <Button variant="ghost" size="sm" onClick={() => void signOut()}>
                    {t('auth.logout')}
                </Button>
            </div>
        </header>
    );
}
