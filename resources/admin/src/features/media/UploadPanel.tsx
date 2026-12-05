import { CheckCircle2, CircleAlert, Upload, X } from 'lucide-react';
import { useRef, useState, type DragEvent } from 'react';
import { useTranslation } from 'react-i18next';
import { Button } from '../../components/ui/button';
import { formatNumber } from '../../lib/digits';
import { cn } from '../../lib/utils';
import type { MediaSummaryData } from '../../types/generated';
import { isCreatingSizes } from './api';
import { formatBytes } from './format';
import type { UploadItem } from './use-uploads';

/**
 * The always-visible drop zone (docs/05): drop files or choose them, with the allowed types and
 * the size limit stated. Uploads in progress, finished and failed are listed below it.
 */
export function UploadPanel({
    summary,
    items,
    onFiles,
    onCancel,
    onDismiss,
    onClearFinished,
    compact = false,
}: {
    summary: MediaSummaryData | undefined;
    items: UploadItem[];
    onFiles: (files: FileList | File[]) => void;
    onCancel: (key: string) => void;
    onDismiss: (key: string) => void;
    onClearFinished: () => void;
    compact?: boolean;
}) {
    const { t, i18n } = useTranslation();
    const input = useRef<HTMLInputElement>(null);
    const [over, setOver] = useState(false);

    const accept = summary?.extensions.map((extension) => `.${extension}`).join(',');
    const types = summary?.extensions.map((extension) => extension.toUpperCase()).join('، ');

    const onDrop = (event: DragEvent<HTMLDivElement>) => {
        event.preventDefault();
        setOver(false);
        if (event.dataTransfer.files.length > 0) {
            onFiles(event.dataTransfer.files);
        }
    };

    const finished = items.some((item) => item.status !== 'waiting' && item.status !== 'uploading');

    return (
        <div className="space-y-2">
            <div
                onDragOver={(event) => {
                    event.preventDefault();
                    setOver(true);
                }}
                onDragLeave={() => setOver(false)}
                onDrop={onDrop}
                className={cn(
                    'flex flex-col items-center justify-center gap-2 rounded-lg border-2 border-dashed p-4 text-center transition-colors',
                    compact ? 'sm:flex-row sm:gap-4' : 'py-6',
                    over ? 'border-primary bg-primary/5' : 'border-input bg-muted/40',
                )}
            >
                <Upload className="size-6 text-muted-foreground" aria-hidden="true" />
                <div className="space-y-0.5">
                    <p className="text-sm font-medium">{t('media.upload.drop')}</p>
                    {summary !== undefined && (
                        <p className="text-xs text-muted-foreground">
                            {t('media.upload.rules', {
                                types,
                                size: formatBytes(summary.max_upload_bytes, i18n.language),
                            })}
                        </p>
                    )}
                </div>
                <Button type="button" variant="outline" onClick={() => input.current?.click()}>
                    {t('media.upload.choose')}
                </Button>
                <input
                    ref={input}
                    type="file"
                    multiple
                    accept={accept}
                    className="sr-only"
                    tabIndex={-1}
                    aria-hidden="true"
                    onChange={(event) => {
                        if (event.target.files !== null && event.target.files.length > 0) {
                            onFiles(event.target.files);
                        }
                        event.target.value = '';
                    }}
                />
            </div>

            {items.length > 0 && (
                <div className="rounded-lg border">
                    <ul
                        aria-label={t('media.upload.list')}
                        className="max-h-60 divide-y overflow-y-auto"
                    >
                        {items.map((item) => (
                            <UploadRow
                                key={item.key}
                                item={item}
                                onCancel={() => onCancel(item.key)}
                                onDismiss={() => onDismiss(item.key)}
                            />
                        ))}
                    </ul>
                    {finished && (
                        <div className="border-t p-1 text-end">
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                onClick={onClearFinished}
                            >
                                {t('media.upload.clear')}
                            </Button>
                        </div>
                    )}
                </div>
            )}
        </div>
    );
}

function UploadRow({
    item,
    onCancel,
    onDismiss,
}: {
    item: UploadItem;
    onCancel: () => void;
    onDismiss: () => void;
}) {
    const { t, i18n } = useTranslation();
    const percent = item.size === 0 ? 0 : Math.min(100, Math.round((item.sent / item.size) * 100));
    const active = item.status === 'waiting' || item.status === 'uploading';

    let status: string;
    if (item.status === 'waiting') {
        status = t('media.upload.waiting');
    } else if (item.status === 'uploading') {
        status = `${formatNumber(percent, i18n.language)}٪`;
    } else if (item.status === 'done') {
        status =
            item.media !== null && isCreatingSizes(item.media)
                ? t('media.upload.creatingSizes')
                : t('media.upload.done');
    } else if (item.status === 'cancelled') {
        status = t('media.upload.cancelled');
    } else {
        status = item.error ?? t('media.upload.failed');
    }

    return (
        <li className="flex items-center gap-3 px-3 py-2 text-sm">
            {item.status === 'done' ? (
                <CheckCircle2 className="size-4 shrink-0 text-primary" aria-hidden="true" />
            ) : item.status === 'failed' ? (
                <CircleAlert className="size-4 shrink-0 text-destructive" aria-hidden="true" />
            ) : (
                <Upload className="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
            )}
            <div className="min-w-0 flex-1 space-y-1">
                <div className="flex items-center justify-between gap-2">
                    <span dir="auto" className="truncate font-medium">
                        {item.name}
                    </span>
                    <span
                        className={cn(
                            'shrink-0 text-xs',
                            item.status === 'failed' ? 'text-destructive' : 'text-muted-foreground',
                        )}
                        role={item.status === 'failed' ? 'alert' : undefined}
                    >
                        {status}
                    </span>
                </div>
                {item.status === 'uploading' && (
                    <div
                        role="progressbar"
                        aria-label={item.name}
                        aria-valuemin={0}
                        aria-valuemax={100}
                        aria-valuenow={percent}
                        className="h-1.5 overflow-hidden rounded-full bg-muted"
                    >
                        <div
                            className="h-full bg-primary transition-all"
                            style={{ width: `${percent}%` }}
                        />
                    </div>
                )}
            </div>
            <Button
                type="button"
                variant="ghost"
                size="icon"
                aria-label={
                    active
                        ? t('media.upload.cancel', { name: item.name })
                        : t('media.upload.dismiss', { name: item.name })
                }
                onClick={active ? onCancel : onDismiss}
            >
                <X className="size-4" aria-hidden="true" />
            </Button>
        </li>
    );
}
