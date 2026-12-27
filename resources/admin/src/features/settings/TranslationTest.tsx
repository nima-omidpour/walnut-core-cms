import { useMutation } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { serverMessage } from '../../components/form/server-errors';
import { Button } from '../../components/ui/button';
import { testTranslation } from './api';

/** Tries the saved translation settings on one short sentence. */
export function TranslationTest({ disabled }: { disabled: boolean }) {
    const { t } = useTranslation();
    const test = useMutation({ mutationFn: testTranslation });

    return (
        <div className="space-y-2 rounded-lg border bg-card p-4">
            <Button
                type="button"
                variant="outline"
                disabled={disabled || test.isPending}
                onClick={() => test.mutate()}
            >
                {test.isPending
                    ? t('settings.translation.testing')
                    : t('settings.translation.test')}
            </Button>
            <p className="text-xs text-muted-foreground">
                {disabled
                    ? t('settings.translation.saveFirst')
                    : t('settings.translation.testHint')}
            </p>
            {test.data !== undefined && !test.isPending && (
                <p
                    role={test.data.ok ? 'status' : 'alert'}
                    className={test.data.ok ? 'text-sm' : 'text-sm text-destructive'}
                >
                    {test.data.ok ? t('settings.translation.works') : null}{' '}
                    <bdi>{test.data.message}</bdi>
                </p>
            )}
            {test.isError && (
                <p role="alert" className="text-sm text-destructive">
                    {serverMessage(test.error) ?? t('form.unexpected')}
                </p>
            )}
        </div>
    );
}
