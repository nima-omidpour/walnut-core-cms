import { useQueryClient } from '@tanstack/react-query';
import { useNavigate } from '@tanstack/react-router';
import { ShieldCheck } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { Button } from '../../components/ui/button';
import { useDocumentTitle } from '../../lib/use-document-title';
import { logout } from '../auth/api';
import { TwoFactorSetup } from './TwoFactorSetup';

/**
 * The only screen for someone whose role requires two-factor and who has not set it up yet;
 * the rest of the admin (and its API) opens once it is done.
 */
export default function TwoFactorRequiredPage() {
    const { t } = useTranslation();
    const queryClient = useQueryClient();
    const navigate = useNavigate();
    useDocumentTitle(t('twoFactor.requiredTitle'));

    return (
        <main className="flex min-h-screen items-center justify-center p-6">
            <div className="w-full max-w-lg space-y-4 rounded-lg border bg-card p-6 text-card-foreground">
                <div className="flex items-center gap-2">
                    <ShieldCheck className="size-6 text-primary" aria-hidden="true" />
                    <h1 className="text-xl font-bold">{t('twoFactor.requiredTitle')}</h1>
                </div>
                <p className="text-sm">{t('twoFactor.requiredDescription')}</p>
                <TwoFactorSetup onDone={() => void navigate({ to: '/' })} />
                <div className="border-t pt-4">
                    <Button
                        variant="ghost"
                        onClick={() =>
                            void logout(queryClient).then(() => navigate({ to: '/login' }))
                        }
                    >
                        {t('auth.logout')}
                    </Button>
                </div>
            </div>
        </main>
    );
}
