import { useMutation } from '@tanstack/react-query';
import { useId } from 'react';
import { useTranslation } from 'react-i18next';
import { serverMessage } from '../../components/form/server-errors';
import { Button } from '../../components/ui/button';
import { toast } from '../../components/ui/toaster';
import { useConfirmedRun } from '../auth/password-confirmation';
import { fetchLog } from './api';

/**
 * The logs are loaded only when asked for, because the server wants the password first. Lines are
 * printed as plain text: React escapes them, and they are never treated as HTML.
 */
export function LogViewer() {
    const { t } = useTranslation();
    const confirmed = useConfirmedRun();
    const selectId = useId();
    const log = useMutation({
        mutationFn: (file?: string) => confirmed(() => fetchLog(file)),
        onError: (error) => toast.error(serverMessage(error) ?? t('form.unexpected')),
    });
    const data = log.data;

    return (
        <section aria-labelledby="system-logs" className="rounded-xl border bg-card p-6">
            <h2 id="system-logs" className="mb-1 font-semibold">
                {t('system.logs.title')}
            </h2>
            <p className="mb-4 text-sm text-muted-foreground">{t('system.logs.description')}</p>

            <div className="flex flex-wrap items-center gap-3">
                <Button
                    variant="outline"
                    disabled={log.isPending}
                    onClick={() => log.mutate(data?.file ?? undefined)}
                >
                    {data === undefined ? t('system.logs.show') : t('system.logs.refresh')}
                </Button>
                {data !== undefined && data.files.length > 1 ? (
                    <>
                        <label htmlFor={selectId} className="text-sm">
                            {t('system.logs.file')}
                        </label>
                        <select
                            id={selectId}
                            dir="ltr"
                            value={data.file ?? ''}
                            disabled={log.isPending}
                            onChange={(event) => log.mutate(event.target.value)}
                            className="h-11 rounded-lg border border-input bg-card px-3 text-sm focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        >
                            {data.files.map((file) => (
                                <option key={file} value={file}>
                                    {file}
                                </option>
                            ))}
                        </select>
                    </>
                ) : null}
            </div>

            {data !== undefined && data.lines.length === 0 ? (
                <p role="status" className="mt-4 text-sm text-muted-foreground">
                    {t('system.logs.empty')}
                </p>
            ) : null}

            {data !== undefined && data.lines.length > 0 ? (
                <>
                    {data.truncated ? (
                        <p className="mt-4 text-xs text-muted-foreground">
                            {t('system.logs.truncated')}
                        </p>
                    ) : null}
                    <pre
                        dir="ltr"
                        tabIndex={0}
                        aria-label={data.file ?? t('system.logs.title')}
                        className="mt-3 max-h-[28rem] overflow-auto rounded-lg bg-muted p-3 text-start text-xs leading-relaxed focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    >
                        {data.lines.join('\n')}
                    </pre>
                </>
            ) : null}
        </section>
    );
}
