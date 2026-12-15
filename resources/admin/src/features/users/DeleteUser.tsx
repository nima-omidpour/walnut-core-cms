import { useState } from 'react';
import { useQueryClient } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { serverMessage } from '../../components/form/server-errors';
import { Button } from '../../components/ui/button';
import { toast } from '../../components/ui/toaster';
import type { UserData } from '../../types/generated';
import { can, useCurrentUser } from '../auth/current-user';
import { useConfirmedRun } from '../auth/password-confirmation';
import { ConfirmDialog } from '../entries/ConfirmDialog';
import { deleteUser } from './api';

/**
 * In the user form: deletes the user after a confirm dialog and the password confirmation. Hidden
 * without `users.delete` and for your own account. The server also refuses someone with a higher
 * role and the last active Super Admin (its Persian message is shown in a toast).
 */
export function DeleteUser({ user, onDone }: { user: UserData; onDone: () => void }) {
    const { t } = useTranslation();
    const me = useCurrentUser();
    const queryClient = useQueryClient();
    const confirmed = useConfirmedRun();
    const [open, setOpen] = useState(false);
    const [busy, setBusy] = useState(false);

    if (!can(me, 'users.delete') || me?.id === user.id) {
        return null;
    }

    async function remove() {
        setBusy(true);
        try {
            await confirmed(() => deleteUser(user.id));
            setOpen(false);
            toast.success(t('users.deleted'));
            await queryClient.invalidateQueries({ queryKey: ['users'] });
            onDone();
        } catch (caught) {
            setOpen(false);
            toast.error(serverMessage(caught) ?? t('users.deleteFailed'));
        } finally {
            setBusy(false);
        }
    }

    return (
        <div className="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-destructive/40 p-3 text-sm">
            <span>{t('users.deleteHint')}</span>
            <Button type="button" variant="destructive" size="sm" onClick={() => setOpen(true)}>
                {t('users.delete')}
            </Button>
            <ConfirmDialog
                open={open}
                onOpenChange={setOpen}
                title={t('users.deleteTitle', { name: user.name })}
                description={t('users.deleteDescription')}
                confirmLabel={t('users.delete')}
                busy={busy}
                onConfirm={() => void remove()}
            />
        </div>
    );
}
