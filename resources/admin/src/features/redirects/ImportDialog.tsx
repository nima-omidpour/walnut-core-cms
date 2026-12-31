import { useQueryClient } from '@tanstack/react-query';
import { useRef, useState, type FormEvent } from 'react';
import { useTranslation } from 'react-i18next';
import { serverMessage, validationErrors } from '../../components/form/server-errors';
import { Button } from '../../components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '../../components/ui/dialog';
import { formatNumber } from '../../lib/digits';
import type { RedirectImportResultData } from '../../types/generated';
import { importRedirects, NOT_FOUND_KEY, REDIRECTS_KEY } from './api';

/**
 * Imports redirects from a CSV file and shows what happened: how many were added, updated and
 * skipped, with the skipped lines and why.
 */
export function ImportDialog({ open, onClose }: { open: boolean; onClose: () => void }) {
    const { t } = useTranslation();
    return (
        <Dialog open={open} onOpenChange={(next) => !next && onClose()}>
            <DialogContent className="max-h-[90vh] w-full max-w-lg overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>{t('redirects.import.title')}</DialogTitle>
                    <DialogDescription>{t('redirects.import.description')}</DialogDescription>
                </DialogHeader>
                {open && <ImportForm onClose={onClose} />}
            </DialogContent>
        </Dialog>
    );
}

function ImportForm({ onClose }: { onClose: () => void }) {
    const { t, i18n } = useTranslation();
    const queryClient = useQueryClient();
    const input = useRef<HTMLInputElement>(null);
    const [file, setFile] = useState<File | null>(null);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [result, setResult] = useState<RedirectImportResultData | null>(null);
    const n = (value: number) => formatNumber(value, i18n.language);

    async function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        if (file === null) {
            setError(t('redirects.import.chooseFile'));
            return;
        }
        setBusy(true);
        setError(null);
        try {
            setResult(await importRedirects(file));
            await Promise.all([
                queryClient.invalidateQueries({ queryKey: [REDIRECTS_KEY] }),
                queryClient.invalidateQueries({ queryKey: [NOT_FOUND_KEY] }),
            ]);
        } catch (failure) {
            setError(
                validationErrors(failure)?.file?.[0] ??
                    serverMessage(failure) ??
                    t('form.unexpected'),
            );
        } finally {
            setBusy(false);
        }
    }

    if (result !== null) {
        const unlisted = result.skipped - result.problems.length;
        return (
            <div className="space-y-4">
                <p role="status" className="text-sm">
                    {t('redirects.import.result', {
                        created: n(result.created),
                        updated: n(result.updated),
                        skipped: n(result.skipped),
                    })}
                </p>
                {result.problems.length > 0 && (
                    <div className="space-y-2">
                        <h3 className="text-sm font-medium">{t('redirects.import.problems')}</h3>
                        <ul className="max-h-64 space-y-1 overflow-y-auto rounded-md border p-3 text-sm">
                            {result.problems.map((problem) => (
                                <li key={problem.line}>
                                    <span className="font-medium">
                                        {t('redirects.import.line', { line: n(problem.line) })}
                                    </span>{' '}
                                    {problem.message}
                                </li>
                            ))}
                        </ul>
                        {unlisted > 0 && (
                            <p className="text-xs text-muted-foreground">
                                {t('redirects.import.more', {
                                    count: unlisted,
                                    shown: n(unlisted),
                                })}
                            </p>
                        )}
                    </div>
                )}
                <DialogFooter>
                    <Button onClick={onClose}>{t('common.close')}</Button>
                </DialogFooter>
            </div>
        );
    }

    return (
        <form noValidate className="space-y-4" onSubmit={(event) => void submit(event)}>
            {error !== null && (
                <p
                    role="alert"
                    className="rounded-md border border-destructive/50 p-3 text-sm text-destructive"
                >
                    {error}
                </p>
            )}
            <div className="space-y-2">
                <label htmlFor="redirects-import-file" className="block text-sm font-medium">
                    {t('redirects.import.file')}
                </label>
                {/* The browser writes its own file button in the browser's language, so ours is shown. */}
                <input
                    ref={input}
                    id="redirects-import-file"
                    type="file"
                    accept=".csv,text/csv"
                    className="sr-only"
                    tabIndex={-1}
                    onChange={(event) => {
                        setFile(event.target.files?.[0] ?? null);
                        setError(null);
                    }}
                />
                <div className="flex flex-wrap items-center gap-3">
                    <Button variant="outline" type="button" onClick={() => input.current?.click()}>
                        {t('media.upload.choose')}
                    </Button>
                    <span role="status" className="text-sm break-all text-muted-foreground">
                        {file === null ? t('redirects.import.noFile') : <bdi>{file.name}</bdi>}
                    </span>
                </div>
                <p className="text-xs text-muted-foreground" dir="ltr">
                    from,to,status
                    <br />
                    /old-page,/new-page,301
                </p>
            </div>
            <DialogFooter>
                <Button variant="outline" type="button" onClick={onClose}>
                    {t('editor.cancel')}
                </Button>
                <Button type="submit" disabled={busy}>
                    {t('redirects.import.submit')}
                </Button>
            </DialogFooter>
        </form>
    );
}
