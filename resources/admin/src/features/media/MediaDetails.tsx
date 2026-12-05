import { useMutation, useQueryClient } from '@tanstack/react-query';
import { Copy, Crop, ExternalLink, Trash2, X } from 'lucide-react';
import { useMemo, useState, type FormEvent } from 'react';
import { useTranslation } from 'react-i18next';
import { serverMessage, validationErrors } from '../../components/form/server-errors';
import { Button } from '../../components/ui/button';
import { Input } from '../../components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '../../components/ui/select';
import { toast } from '../../components/ui/toaster';
import { displayDigits } from '../../lib/digits';
import { formatDate } from '../../lib/jalali';
import type { MediaData, MediaFolderData } from '../../types/generated';
import { ConfirmDialog } from '../entries/ConfirmDialog';
import { deleteMedia, isCreatingSizes, MEDIA_KEY, updateMedia } from './api';
import { flattenFolders } from './FolderTree';
import { formatBytes } from './format';
import { ImageCropperDialog } from './ImageCropper';
import { MediaThumb } from './MediaThumb';

const ROOT = 'root';

/**
 * The details panel (docs/05), on the end side of the library: preview, metadata, alt text first
 * with a hint, name, caption, folder, the file URL with a copy button, save, crop (images) and
 * "delete permanently". Fields are read-only when the person may not edit this file.
 */
export function MediaDetails({
    media,
    folders,
    canUpload,
    onClose,
    onDeleted,
    onCropped,
}: {
    media: MediaData;
    folders: MediaFolderData[];
    canUpload: boolean;
    onClose: () => void;
    onDeleted: () => void;
    onCropped: (copy: MediaData) => void;
}) {
    const { t, i18n } = useTranslation();
    const queryClient = useQueryClient();
    const flat = useMemo(() => flattenFolders(folders), [folders]);
    const readOnly = !media.abilities.update;

    const [alt, setAlt] = useState(media.alt ?? '');
    const [name, setName] = useState(media.name);
    const [caption, setCaption] = useState(media.caption ?? '');
    const [folder, setFolder] = useState(media.folder_id === null ? ROOT : String(media.folder_id));
    const [errors, setErrors] = useState<Record<string, string[]>>({});
    const [confirming, setConfirming] = useState(false);
    const [cropping, setCropping] = useState(false);

    const dirty =
        alt !== (media.alt ?? '') ||
        name !== media.name ||
        caption !== (media.caption ?? '') ||
        folder !== (media.folder_id === null ? ROOT : String(media.folder_id));

    const save = useMutation({
        mutationFn: () =>
            updateMedia(media.id, {
                name: name.trim(),
                alt: alt.trim() === '' ? null : alt.trim(),
                caption: caption.trim() === '' ? null : caption.trim(),
                folder_id: folder === ROOT ? null : Number(folder),
            }),
        onSuccess: async () => {
            setErrors({});
            toast.success(t('media.details.saved'));
            await queryClient.invalidateQueries({ queryKey: MEDIA_KEY });
        },
        onError: (error) => {
            const found = validationErrors(error);
            if (found !== null) {
                setErrors(found);
                return;
            }
            toast.error(serverMessage(error) ?? t('form.unexpected'));
        },
    });

    const remove = useMutation({
        mutationFn: () => deleteMedia(media.id),
        onSuccess: async () => {
            setConfirming(false);
            toast.success(t('media.details.deleted'));
            onDeleted();
            await queryClient.invalidateQueries({ queryKey: MEDIA_KEY });
        },
        onError: (error) => toast.error(serverMessage(error) ?? t('form.unexpected')),
    });

    const copyUrl = async () => {
        try {
            await navigator.clipboard.writeText(media.url);
            toast.success(t('media.details.copied'));
        } catch {
            toast.error(t('media.details.copyFailed'));
        }
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        if (name.trim() === '') {
            setErrors({ name: [t('media.details.nameRequired')] });
            return;
        }
        save.mutate();
    };

    const fieldError = (key: string) => {
        const message = errors[key]?.[0];
        return message === undefined ? null : (
            <p id={`media-${key}-error`} role="alert" className="text-sm text-destructive">
                {message}
            </p>
        );
    };

    const meta: [string, string][] = [
        [
            t('media.details.type'),
            `${t(`media.kinds.${media.kind}`)} (${media.extension.toUpperCase()})`,
        ],
        [t('media.details.size'), formatBytes(media.size, i18n.language)],
    ];
    if (media.width !== null && media.height !== null) {
        meta.push([
            t('media.details.dimensions'),
            displayDigits(`${media.width} × ${media.height}`, i18n.language),
        ]);
    }
    if (media.created_at !== null) {
        meta.push([
            t('media.details.uploaded'),
            formatDate(media.created_at, i18n.language, { withTime: true }),
        ]);
    }
    if (media.uploader !== null) {
        meta.push([t('media.details.uploader'), media.uploader.name]);
    }

    return (
        <aside
            aria-labelledby="media-details-title"
            className="space-y-4 rounded-lg border bg-card p-4 text-card-foreground"
        >
            <div className="flex items-start justify-between gap-2">
                <h2
                    id="media-details-title"
                    className="min-w-0 truncate text-base font-semibold"
                    dir="auto"
                >
                    {media.name}
                </h2>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    aria-label={t('common.close')}
                    onClick={onClose}
                    className="-mt-2 -me-2 shrink-0"
                >
                    <X className="size-4" aria-hidden="true" />
                </Button>
            </div>

            <div className="overflow-hidden rounded-md bg-muted">
                {media.kind === 'image' ? (
                    <img
                        src={media.medium_url ?? media.url}
                        alt={media.alt ?? ''}
                        className="mx-auto max-h-64 w-auto object-contain"
                    />
                ) : media.kind === 'video' ? (
                    <video
                        src={media.url}
                        controls
                        preload="metadata"
                        className="max-h-64 w-full"
                    />
                ) : media.kind === 'audio' ? (
                    <audio src={media.url} controls preload="metadata" className="w-full p-2" />
                ) : (
                    <MediaThumb media={media} className="aspect-video" />
                )}
            </div>
            {isCreatingSizes(media) && (
                <p role="status" className="text-xs text-muted-foreground">
                    {t('media.upload.creatingSizes')}
                </p>
            )}

            <dl className="grid grid-cols-[auto_1fr] gap-x-3 gap-y-1 text-sm">
                {meta.map(([label, value]) => (
                    <div key={label} className="contents">
                        <dt className="text-muted-foreground">{label}</dt>
                        <dd className="min-w-0 truncate">{value}</dd>
                    </div>
                ))}
            </dl>

            <form onSubmit={submit} className="space-y-3" noValidate>
                <div className="space-y-1.5">
                    <label htmlFor="media-alt" className="block text-sm font-medium">
                        {t('media.details.alt')}
                    </label>
                    <Input
                        id="media-alt"
                        value={alt}
                        maxLength={255}
                        readOnly={readOnly}
                        aria-describedby="media-alt-hint"
                        aria-invalid={errors.alt !== undefined}
                        onChange={(event) => setAlt(event.target.value)}
                    />
                    <p id="media-alt-hint" className="text-xs text-muted-foreground">
                        {t('media.details.altHint')}
                    </p>
                    {fieldError('alt')}
                </div>

                <div className="space-y-1.5">
                    <label htmlFor="media-name" className="block text-sm font-medium">
                        {t('media.details.name')}
                    </label>
                    <Input
                        id="media-name"
                        value={name}
                        maxLength={190}
                        readOnly={readOnly}
                        dir="auto"
                        aria-invalid={errors.name !== undefined}
                        aria-describedby={
                            errors.name !== undefined ? 'media-name-error' : undefined
                        }
                        onChange={(event) => setName(event.target.value)}
                    />
                    {fieldError('name')}
                </div>

                <div className="space-y-1.5">
                    <label htmlFor="media-caption" className="block text-sm font-medium">
                        {t('media.details.caption')}
                    </label>
                    <textarea
                        id="media-caption"
                        value={caption}
                        maxLength={2000}
                        readOnly={readOnly}
                        rows={2}
                        aria-invalid={errors.caption !== undefined}
                        onChange={(event) => setCaption(event.target.value)}
                        className="w-full rounded-lg border border-input bg-card px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                    />
                    {fieldError('caption')}
                </div>

                <div className="space-y-1.5">
                    <label id="media-folder-label" className="block text-sm font-medium">
                        {t('media.details.folder')}
                    </label>
                    <Select value={folder} onValueChange={setFolder} disabled={readOnly}>
                        <SelectTrigger aria-labelledby="media-folder-label">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value={ROOT}>{t('media.folders.root')}</SelectItem>
                            {flat.map((item) => (
                                <SelectItem key={item.id} value={String(item.id)}>
                                    {`${'— '.repeat(item.depth)}${item.name}`}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    {fieldError('folder_id')}
                </div>

                <div className="space-y-1.5">
                    <label htmlFor="media-url" className="block text-sm font-medium">
                        {t('media.details.url')}
                    </label>
                    <div className="flex gap-1">
                        <Input
                            id="media-url"
                            value={media.url}
                            readOnly
                            dir="ltr"
                            className="min-w-0 flex-1"
                        />
                        <Button
                            type="button"
                            variant="outline"
                            size="icon"
                            aria-label={t('media.details.copy')}
                            title={t('media.details.copy')}
                            onClick={() => void copyUrl()}
                        >
                            <Copy className="size-4" aria-hidden="true" />
                        </Button>
                        <Button
                            asChild
                            variant="outline"
                            size="icon"
                            aria-label={t('media.details.open')}
                            title={t('media.details.open')}
                        >
                            <a href={media.url} target="_blank" rel="noopener noreferrer">
                                <ExternalLink className="size-4" aria-hidden="true" />
                            </a>
                        </Button>
                    </div>
                </div>

                {!readOnly && (
                    <Button type="submit" className="w-full" disabled={!dirty || save.isPending}>
                        {save.isPending ? t('form.saving') : t('common.save')}
                    </Button>
                )}
            </form>

            <div className="flex flex-wrap gap-2 border-t pt-3">
                {media.kind === 'image' && canUpload && (
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        onClick={() => setCropping(true)}
                    >
                        <Crop className="size-4" aria-hidden="true" />
                        {t('media.details.crop')}
                    </Button>
                )}
                {media.abilities.delete && (
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        className="text-destructive"
                        onClick={() => setConfirming(true)}
                    >
                        <Trash2 className="size-4" aria-hidden="true" />
                        {t('media.details.delete')}
                    </Button>
                )}
            </div>

            <ConfirmDialog
                open={confirming}
                onOpenChange={setConfirming}
                title={t('media.details.deleteTitle', { name: media.name })}
                description={t('media.details.deleteDescription')}
                confirmLabel={t('media.details.confirmDelete')}
                busy={remove.isPending}
                onConfirm={() => remove.mutate()}
            />
            {media.kind === 'image' && canUpload && (
                <ImageCropperDialog
                    media={media}
                    open={cropping}
                    onOpenChange={setCropping}
                    onSaved={onCropped}
                />
            )}
        </aside>
    );
}
