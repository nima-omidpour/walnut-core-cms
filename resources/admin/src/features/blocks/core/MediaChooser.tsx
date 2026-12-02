import { ImageIcon } from 'lucide-react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { Button } from '../../../components/ui/button';
import { displayDigits } from '../../../lib/digits';
import { useMediaSource, type MediaItem } from '../context';

/**
 * The empty state of an image or gallery block: a button that opens the media library. Until
 * the library exists (task 1.12) the button is disabled and says so.
 */
export function MediaChooser({
    multiple,
    onPick,
    label,
}: {
    multiple: boolean;
    onPick: (items: MediaItem[]) => void;
    label: string;
}) {
    const { t } = useTranslation();
    const media = useMediaSource();
    const [busy, setBusy] = useState(false);

    const choose = async () => {
        if (media === null) {
            return;
        }
        setBusy(true);
        try {
            const items = await media.pick({ multiple });
            if (items.length > 0) {
                onPick(items);
            }
        } finally {
            setBusy(false);
        }
    };

    return (
        <div className="flex flex-col items-center gap-3 rounded-md border border-dashed border-input bg-muted p-6 text-center">
            <ImageIcon className="size-8 text-muted-foreground" aria-hidden />
            <p className="text-sm text-muted-foreground">
                {multiple ? t('blocks.media.emptyMany') : t('blocks.media.empty')}
            </p>
            <Button
                variant="outline"
                disabled={media === null || busy}
                onClick={() => void choose()}
            >
                {label}
            </Button>
            {media === null && (
                <p className="text-xs text-muted-foreground">{t('blocks.media.unavailable')}</p>
            )}
        </div>
    );
}

/** A preview of a chosen media item, or its number when no preview is known. */
export function MediaPreview({
    id,
    alt,
    className,
}: {
    id: number;
    alt: string;
    className?: string;
}) {
    const { t, i18n } = useTranslation();
    const url = useMediaSource()?.thumbnail?.(id) ?? null;

    if (url === null) {
        return (
            <div
                className={`flex items-center justify-center rounded-md bg-muted text-sm text-muted-foreground ${className ?? ''}`}
            >
                {t('blocks.media.item', { id: displayDigits(id, i18n.language) })}
            </div>
        );
    }

    return <img src={url} alt={alt} className={`rounded-md object-cover ${className ?? ''}`} />;
}
