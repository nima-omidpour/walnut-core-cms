import { useState, type ReactNode } from 'react';
import { useQueryClient } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { z } from 'zod';
import { Form, SubmitButton } from '../../components/form/Form';
import { serverMessage } from '../../components/form/server-errors';
import { useZodForm } from '../../components/form/use-zod-form';
import { Button } from '../../components/ui/button';
import { toLatinDigits } from '../../lib/digits';
import { useFocusOnMount } from '../../lib/use-focus-on-mount';
import type { TwoFactorSetupData } from '../../types/generated';
import { meQueryOptions } from '../auth/api';
import { useConfirmedRun } from '../auth/password-confirmation';
import { CodeField } from './CodeField';
import { RecoveryCodes } from './RecoveryCodes';
import { confirmTwoFactorSetup, groupSecret, startTwoFactorSetup } from './api';

type Step =
    | { name: 'intro' }
    | { name: 'scan'; setup: TwoFactorSetupData }
    | { name: 'codes'; codes: string[] };

/**
 * Turning two-factor on, in three steps: start (a new secret), scan the QR code (or type the
 * secret) and enter the app's code, then save the recovery codes. Used on the profile page and
 * on the setup screen a role that requires two-factor sends people to.
 */
export function TwoFactorSetup({
    onDone,
    onCancel,
}: {
    onDone: () => void;
    onCancel?: () => void;
}) {
    const { t } = useTranslation();
    const confirmed = useConfirmedRun();
    const queryClient = useQueryClient();
    const [step, setStep] = useState<Step>({ name: 'intro' });
    const [starting, setStarting] = useState(false);
    const [error, setError] = useState<string | null>(null);

    async function start() {
        setStarting(true);
        setError(null);
        try {
            setStep({ name: 'scan', setup: await confirmed(startTwoFactorSetup) });
        } catch (caught) {
            setError(serverMessage(caught) ?? t('twoFactor.failed'));
        } finally {
            setStarting(false);
        }
    }

    async function finish() {
        // /me now says two-factor is on, which also lifts the setup requirement. Fetched now,
        // so the route guard reads the new state.
        await queryClient.fetchQuery({ ...meQueryOptions, staleTime: 0 });
        onDone();
    }

    if (step.name === 'intro') {
        return (
            <StepPanel key="intro">
                <p className="text-sm text-muted-foreground">{t('twoFactor.intro')}</p>
                {error !== null && (
                    <p role="alert" className="text-sm text-destructive">
                        {error}
                    </p>
                )}
                <div className="flex flex-wrap gap-2">
                    <Button onClick={() => void start()} disabled={starting} aria-busy={starting}>
                        {t('twoFactor.start')}
                    </Button>
                    {onCancel !== undefined && (
                        <Button variant="outline" onClick={onCancel}>
                            {t('editor.cancel')}
                        </Button>
                    )}
                </div>
            </StepPanel>
        );
    }

    if (step.name === 'scan') {
        return (
            <ScanStep
                setup={step.setup}
                onConfirmed={(codes) => setStep({ name: 'codes', codes })}
                onCancel={onCancel}
            />
        );
    }

    return (
        <StepPanel key="codes">
            <p role="status" className="text-sm font-medium">
                {t('twoFactor.enabled')}
            </p>
            <RecoveryCodes codes={step.codes} />
            <Button onClick={() => void finish()}>{t('twoFactor.savedCodes')}</Button>
        </StepPanel>
    );
}

/** One step. Each replaces the button that led to it, so focus moves along. */
function StepPanel({ children }: { children: ReactNode }) {
    const ref = useFocusOnMount<HTMLDivElement>();
    return (
        <div ref={ref} tabIndex={-1} className="space-y-4 focus:outline-none">
            {children}
        </div>
    );
}

function ScanStep({
    setup,
    onConfirmed,
    onCancel,
}: {
    setup: TwoFactorSetupData;
    onConfirmed: (codes: string[]) => void;
    onCancel?: () => void;
}) {
    const { t } = useTranslation();
    const confirmed = useConfirmedRun();
    const form = useZodForm(
        z.object({
            code: z
                .string()
                .trim()
                .refine(
                    (value) => /^\d{6}$/.test(toLatinDigits(value).replace(/\s/g, '')),
                    t('twoFactor.codeInvalid'),
                ),
        }),
        { defaultValues: { code: '' } },
    );

    return (
        <StepPanel>
            <ol className="list-decimal space-y-1 ps-5 text-sm text-muted-foreground">
                <li>{t('twoFactor.stepApp')}</li>
                <li>{t('twoFactor.stepScan')}</li>
                <li>{t('twoFactor.stepCode')}</li>
            </ol>
            <div className="flex flex-col items-center gap-3 sm:flex-row sm:items-start">
                {/* A server-drawn SVG in an <img>: never inserted into the page as markup. */}
                <img
                    src={setup.qr_code}
                    alt={t('twoFactor.qrAlt')}
                    width={220}
                    height={220}
                    className="shrink-0 rounded-lg bg-white p-2"
                />
                <div className="min-w-0 space-y-1 text-sm">
                    <p className="text-muted-foreground">{t('twoFactor.manual')}</p>
                    <code
                        dir="ltr"
                        className="block break-all rounded-md bg-muted px-3 py-2 font-mono text-sm"
                    >
                        {groupSecret(setup.secret)}
                    </code>
                </div>
            </div>
            <Form
                form={form}
                onSubmit={async ({ code }) => {
                    const result = await confirmed(() =>
                        confirmTwoFactorSetup(toLatinDigits(code).replace(/\s/g, '')),
                    );
                    onConfirmed(result.recovery_codes);
                }}
            >
                <CodeField name="code" label={t('twoFactor.code')} />
                <div className="flex flex-wrap gap-2">
                    <SubmitButton>{t('twoFactor.verify')}</SubmitButton>
                    {onCancel !== undefined && (
                        <Button variant="outline" onClick={onCancel}>
                            {t('editor.cancel')}
                        </Button>
                    )}
                </div>
            </Form>
        </StepPanel>
    );
}
