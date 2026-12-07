import { useState } from 'react';
import { useQueryClient } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { serverMessage } from '../../components/form/server-errors';
import { Button } from '../../components/ui/button';
import { toast } from '../../components/ui/toaster';
import type { UserData } from '../../types/generated';
import { useConfirmedRun } from '../auth/password-confirmation';
import { ConfirmDialog } from '../entries/ConfirmDialog';
import { resetUserTwoFactor } from './api';

/**
 * In the user form: turns off someone's two-factor when they lost their phone and their recovery
 * codes. They are emailed, and set it up again at their next sign-in if a role requires it.
 */
export function ResetUserTwoFactor({ user, onDone }: { user: UserData; onDone: () => void }) {
    const { t } = useTranslation();
    const queryClient = useQueryClient();
    const confirmed = useConfirmedRun();
    const [open, setOpen] = useState(false);
    const [busy, setBusy] = useState(false);

    async function reset() {
        setBusy(true);
        try {
            await confirmed(() => resetUserTwoFactor(user.id));
            setOpen(false);
            toast.success(t('twoFactor.resetDone'));
            await queryClient.invalidateQueries({ queryKey: ['users'] });
            onDone();
        } catch (caught) {
            toast.error(serverMessage(caught) ?? t('twoFactor.failed'));
        } finally {
            setBusy(false);
        }
    }

    return (
        <div className="flex flex-wrap items-center justify-between gap-2 rounded-lg border p-3 text-sm">
            <span>{t('twoFactor.userOn')}</span>
            <Button type="button" variant="outline" size="sm" onClick={() => setOpen(true)}>
                {t('twoFactor.turnOff')}
            </Button>
            <ConfirmDialog
                open={open}
                onOpenChange={setOpen}
                title={t('twoFactor.resetTitle', { name: user.name })}
                description={t('twoFactor.resetDescription')}
                confirmLabel={t('twoFactor.turnOff')}
                busy={busy}
                onConfirm={() => void reset()}
            />
        </div>
    );
}
