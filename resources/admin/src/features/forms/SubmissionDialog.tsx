import { useQuery, useQueryClient } from '@tanstack/react-query';
import { Download } from 'lucide-react';
import { useEffect } from 'react';
import { useTranslation } from 'react-i18next';
import { Button } from '../../components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '../../components/ui/dialog';
import { toast } from '../../components/ui/toaster';
import { formatNumber } from '../../lib/digits';
import { formatDate } from '../../lib/jalali';
import { downloadAttachment, FORMS_KEY, readSubmission } from './api';

/** One message in full, with its files. Opening it marks it read. */
export function SubmissionDialog({
    formId,
    submissionId,
    listKey,
    onClose,
}: {
    formId: number;
    /** Null while closed. */
    submissionId: number | null;
    /** The list's query key, refreshed once the message is read. */
    listKey: string;
    onClose: () => void;
}) {
    const { t, i18n } = useTranslation();
    const queryClient = useQueryClient();
    const query = useQuery({
        queryKey: ['form-message', formId, submissionId],
        queryFn: () => readSubmission(formId, submissionId ?? 0),
        enabled: submissionId !== null,
        retry: false,
    });
    const message = query.data;
    const readId = message?.id;

    useEffect(() => {
        if (readId !== undefined) {
            void queryClient.invalidateQueries({ queryKey: [listKey] });
            void queryClient.invalidateQueries({ queryKey: FORMS_KEY });
        }
    }, [readId, listKey, queryClient]);

    async function download(index: number, name: string) {
        try {
            await downloadAttachment(formId, submissionId ?? 0, index, name);
        } catch {
            toast.error(t('forms.messageList.downloadFailed'));
        }
    }

    return (
        <Dialog open={submissionId !== null} onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="max-h-[90dvh] w-full max-w-2xl overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>{t('forms.messageList.message')}</DialogTitle>
                    <DialogDescription>
                        {message?.created_at
                            ? formatDate(message.created_at, i18n.language, { withTime: true })
                            : ''}
                    </DialogDescription>
                </DialogHeader>

                {query.isError && (
                    <p role="alert" className="text-sm text-destructive">
                        {t('form.unexpected')}
                    </p>
                )}

                {message !== undefined && (
                    <div className="space-y-4 text-start">
                        <dl className="space-y-3">
                            {message.values.map((value) => (
                                <div key={value.name}>
                                    <dt className="text-xs text-muted-foreground">{value.label}</dt>
                                    <dd className="whitespace-pre-wrap break-words" dir="auto">
                                        {value.value}
                                    </dd>
                                </div>
                            ))}
                        </dl>

                        {message.files.length > 0 && (
                            <ul className="space-y-2">
                                {message.files.map((file, index) => (
                                    <li key={index} className="flex flex-wrap items-center gap-2">
                                        <span className="text-xs text-muted-foreground">
                                            {file.label}
                                        </span>
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            onClick={() => void download(index, file.name)}
                                        >
                                            <Download className="size-4" aria-hidden="true" />
                                            <span dir="auto">{file.name}</span>
                                        </Button>
                                        <span className="text-xs text-muted-foreground">
                                            {t('forms.messageList.kilobytes', {
                                                shown: formatNumber(
                                                    Math.max(1, Math.round(file.size / 1024)),
                                                    i18n.language,
                                                ),
                                            })}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        )}

                        <dl className="space-y-1 border-t pt-3 text-xs text-muted-foreground">
                            {message.source !== null && (
                                <div className="flex flex-wrap gap-1">
                                    <dt>{t('forms.messageList.page')}:</dt>
                                    <dd dir="ltr">{message.source}</dd>
                                </div>
                            )}
                            {message.ip !== null && (
                                <div className="flex flex-wrap gap-1">
                                    <dt>IP:</dt>
                                    <dd dir="ltr">{message.ip}</dd>
                                </div>
                            )}
                            {message.user_agent !== null && (
                                <div className="flex flex-wrap gap-1">
                                    <dt>{t('forms.messageList.browser')}:</dt>
                                    <dd dir="ltr" className="break-all">
                                        {message.user_agent}
                                    </dd>
                                </div>
                            )}
                        </dl>
                    </div>
                )}
            </DialogContent>
        </Dialog>
    );
}
