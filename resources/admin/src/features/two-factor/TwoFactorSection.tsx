import { useRef, useState } from 'react';
import { useQueryClient } from '@tanstack/react-query';
import { useNavigate } from '@tanstack/react-router';
import { ShieldCheck, ShieldOff } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { serverMessage } from '../../components/form/server-errors';
import { Button } from '../../components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '../../components/ui/dialog';
import { toast } from '../../components/ui/toaster';
import { displayDigits } from '../../lib/digits';
import type { CurrentUserData } from '../../types/generated';
import { meQueryOptions } from '../auth/api';
import { useConfirmedRun } from '../auth/password-confirmation';
import { ConfirmDialog } from '../entries/ConfirmDialog';
import { RecoveryCodes } from './RecoveryCodes';
import { TwoFactorSetup } from './TwoFactorSetup';
import { disableTwoFactor, regenerateRecoveryCodes } from './api';

/** The profile's two-factor section: turn it on, make new recovery codes, or turn it off. */
export function TwoFactorSection({ user }: { user: CurrentUserData }) {
    const { t, i18n } = useTranslation();
    const queryClient = useQueryClient();
    const confirmed = useConfirmedRun();
    const navigate = useNavigate();
    const [settingUp, setSettingUp] = useState(false);
    const [disabling, setDisabling] = useState(false);
    const [busy, setBusy] = useState(false);
    const [codes, setCodes] = useState<string[] | null>(null);
    const status = user.two_factor;
    const titleRef = useRef<HTMLHeadingElement>(null);

    function closeSetup() {
        setSettingUp(false);
        // The button that had focus goes away with the steps.
        titleRef.current?.focus();
    }

    async function refresh() {
        await queryClient.fetchQuery({ ...meQueryOptions, staleTime: 0 });
    }

    async function newCodes() {
        setBusy(true);
        try {
            const result = await confirmed(regenerateRecoveryCodes);
            setCodes(result.recovery_codes);
            await refresh();
        } catch (caught) {
            toast.error(serverMessage(caught) ?? t('twoFactor.failed'));
        } finally {
            setBusy(false);
        }
    }

    async function turnOff() {
        setBusy(true);
        try {
            await confirmed(disableTwoFactor);
            setDisabling(false);
            toast.success(t('twoFactor.disabled'));
            await refresh();
            // A role requires it: the admin stays closed until it is set up again.
            if (status.required) {
                await navigate({ to: '/two-factor-setup' });
            }
        } catch (caught) {
            toast.error(serverMessage(caught) ?? t('twoFactor.failed'));
        } finally {
            setBusy(false);
        }
    }

    return (
        <section
            aria-labelledby="two-factor-title"
            className="space-y-3 rounded-xl border bg-card p-6"
        >
            <div className="flex items-start gap-3">
                {status.enabled ? (
                    <ShieldCheck
                        className="mt-0.5 size-5 shrink-0 text-primary"
                        aria-hidden="true"
                    />
                ) : (
                    <ShieldOff
                        className="mt-0.5 size-5 shrink-0 text-muted-foreground"
                        aria-hidden="true"
                    />
                )}
                <div className="space-y-1">
                    <h2
                        ref={titleRef}
                        id="two-factor-title"
                        tabIndex={-1}
                        className="text-sm font-medium focus:outline-none"
                    >
                        {t('twoFactor.title')}
                    </h2>
                    <p className="text-sm text-muted-foreground">
                        {status.enabled
                            ? t('twoFactor.statusOn', {
                                  left: displayDigits(status.recovery_codes_left, i18n.language),
                              })
                            : t('twoFactor.statusOff')}
                    </p>
                    {status.required && (
                        <p className="text-xs text-muted-foreground">
                            {t('twoFactor.requiredNote')}
                        </p>
                    )}
                </div>
            </div>

            {!status.enabled && !settingUp && (
                <Button onClick={() => setSettingUp(true)}>{t('twoFactor.turnOn')}</Button>
            )}
            {!status.enabled && settingUp && (
                <TwoFactorSetup onDone={closeSetup} onCancel={closeSetup} />
            )}
            {status.enabled && (
                <div className="flex flex-wrap gap-2">
                    <Button variant="outline" disabled={busy} onClick={() => void newCodes()}>
                        {t('twoFactor.newCodes')}
                    </Button>
                    <Button variant="outline" disabled={busy} onClick={() => setDisabling(true)}>
                        {t('twoFactor.turnOff')}
                    </Button>
                </div>
            )}

            <ConfirmDialog
                open={disabling}
                onOpenChange={setDisabling}
                title={t('twoFactor.turnOffTitle')}
                description={
                    status.required
                        ? t('twoFactor.turnOffRequired')
                        : t('twoFactor.turnOffDescription')
                }
                confirmLabel={t('twoFactor.turnOff')}
                busy={busy}
                onConfirm={() => void turnOff()}
            />

            <Dialog open={codes !== null} onOpenChange={(open) => !open && setCodes(null)}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>{t('twoFactor.recoveryCodes')}</DialogTitle>
                        <DialogDescription>{t('twoFactor.newCodesDescription')}</DialogDescription>
                    </DialogHeader>
                    {codes !== null && <RecoveryCodes codes={codes} />}
                    <Button onClick={() => setCodes(null)}>{t('twoFactor.savedCodes')}</Button>
                </DialogContent>
            </Dialog>
        </section>
    );
}
