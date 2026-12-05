import { FileAudio, FileText, FileVideo, Image as ImageIcon, LoaderCircle } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { cn } from '../../lib/utils';
import type { MediaData, MediaKind } from '../../types/generated';
import { isCreatingSizes } from './api';

const ICONS: Record<MediaKind, typeof FileText> = {
    image: ImageIcon,
    video: FileVideo,
    audio: FileAudio,
    document: FileText,
};

/**
 * A small preview of a file: the WebP thumbnail of an image, or an icon for its kind. While the
 * sizes of a new image are being made it says "creating sizes…" instead.
 */
export function MediaThumb({ media, className }: { media: MediaData; className?: string }) {
    const { t } = useTranslation();
    if (media.thumb_url !== null) {
        return (
            <img
                src={media.thumb_url}
                alt=""
                loading="lazy"
                decoding="async"
                className={cn('size-full bg-muted object-cover', className)}
            />
        );
    }

    const creating = isCreatingSizes(media);
    const Icon = creating ? LoaderCircle : ICONS[media.kind];
    return (
        <div
            className={cn(
                'flex size-full flex-col items-center justify-center gap-1 bg-muted p-2 text-muted-foreground',
                className,
            )}
        >
            <Icon className={cn('size-8', creating && 'animate-spin')} aria-hidden="true" />
            <span className="text-xs font-medium uppercase">
                {creating ? t('media.upload.creatingSizes') : media.extension}
            </span>
        </div>
    );
}
