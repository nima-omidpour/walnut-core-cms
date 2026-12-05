import { useRef, useState, type KeyboardEvent, type PointerEvent } from 'react';
import { useTranslation } from 'react-i18next';
import { Button } from '../../components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '../../components/ui/dialog';
import { toast } from '../../components/ui/toaster';
import { displayDigits, formatNumber } from '../../lib/digits';
import { cn } from '../../lib/utils';
import type { MediaData } from '../../types/generated';
import {
    ASPECTS,
    cropOutputType,
    croppedName,
    initialRect,
    moveRect,
    resizeRect,
    type Handle,
    type Rect,
    type Size,
} from './crop';
import { uploadFile } from './uploader';
import { serverMessage, validationErrors } from '../../components/form/server-errors';

type Drag = { kind: 'move' | Handle; startX: number; startY: number; start: Rect; scale: number };

// Corners of the frame, in image (physical) coordinates: the picture is never mirrored.
const HANDLES: { handle: Handle; x: string; y: string; cursor: string }[] = [
    { handle: 'nw', x: '0%', y: '0%', cursor: 'nwse-resize' },
    { handle: 'ne', x: '100%', y: '0%', cursor: 'nesw-resize' },
    { handle: 'sw', x: '0%', y: '100%', cursor: 'nesw-resize' },
    { handle: 'se', x: '100%', y: '100%', cursor: 'nwse-resize' },
];

/**
 * Crops an image and saves the result as a new file in the same folder; the original is never
 * changed (pages that use it keep their image). Drag the frame to move it and the corners to
 * resize it; from the keyboard, the arrow keys move it and Shift + arrows resize it. The copy is
 * uploaded like any other file, so the server checks and re-encodes it.
 */
export function ImageCropperDialog({
    media,
    open,
    onOpenChange,
    onSaved,
}: {
    media: MediaData;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    onSaved: (copy: MediaData) => void;
}) {
    const { t } = useTranslation();
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-h-[95vh] w-full max-w-3xl overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>{t('media.crop.title')}</DialogTitle>
                    <DialogDescription>{t('media.crop.description')}</DialogDescription>
                </DialogHeader>
                {open && (
                    <Cropper
                        media={media}
                        onCancel={() => onOpenChange(false)}
                        onSaved={(copy) => {
                            onSaved(copy);
                            onOpenChange(false);
                        }}
                    />
                )}
            </DialogContent>
        </Dialog>
    );
}

function Cropper({
    media,
    onCancel,
    onSaved,
}: {
    media: MediaData;
    onCancel: () => void;
    onSaved: (copy: MediaData) => void;
}) {
    const { t, i18n } = useTranslation();
    const image = useRef<HTMLImageElement>(null);
    const [size, setSize] = useState<Size | null>(null);
    const [aspect, setAspect] = useState<string>('free');
    const [rect, setRect] = useState<Rect | null>(null);
    const [drag, setDrag] = useState<Drag | null>(null);
    const [busy, setBusy] = useState(false);
    const [progress, setProgress] = useState(0);

    const ratio = ASPECTS.find((option) => option.key === aspect)?.ratio ?? null;

    const onLoad = () => {
        const element = image.current;
        if (element === null) {
            return;
        }
        const natural = { width: element.naturalWidth, height: element.naturalHeight };
        setSize(natural);
        setRect(initialRect(natural, ratio));
    };

    const chooseAspect = (key: string) => {
        setAspect(key);
        if (size !== null) {
            setRect(initialRect(size, ASPECTS.find((option) => option.key === key)?.ratio ?? null));
        }
    };

    const startDrag = (kind: Drag['kind']) => (event: PointerEvent<HTMLElement>) => {
        if (rect === null || size === null || busy) {
            return;
        }
        event.preventDefault();
        event.stopPropagation();
        event.currentTarget.setPointerCapture(event.pointerId);
        // Screen pixels to image pixels: the stage is exactly as wide as the shown image.
        const stage = event.currentTarget.closest<HTMLElement>('[data-crop-stage]');
        const shown = stage?.clientWidth ?? 0;
        const scale = shown === 0 ? 1 : size.width / shown;
        setDrag({ kind, startX: event.clientX, startY: event.clientY, start: rect, scale });
    };

    const onPointerMove = (event: PointerEvent<HTMLElement>) => {
        if (drag === null || size === null) {
            return;
        }
        const dx = (event.clientX - drag.startX) * drag.scale;
        const dy = (event.clientY - drag.startY) * drag.scale;
        setRect(
            drag.kind === 'move'
                ? moveRect(drag.start, dx, dy, size)
                : resizeRect(drag.start, drag.kind, dx, dy, ratio, size),
        );
    };

    const onKeyDown = (event: KeyboardEvent<HTMLElement>) => {
        if (rect === null || size === null) {
            return;
        }
        const step = Math.max(1, Math.round(Math.max(size.width, size.height) / 100));
        const moves: Record<string, [number, number]> = {
            ArrowLeft: [-step, 0],
            ArrowRight: [step, 0],
            ArrowUp: [0, -step],
            ArrowDown: [0, step],
        };
        const move = moves[event.key];
        if (move === undefined) {
            return;
        }
        event.preventDefault();
        setRect(
            event.shiftKey
                ? resizeRect(rect, 'se', move[0], move[1], ratio, size)
                : moveRect(rect, move[0], move[1], size),
        );
    };

    const save = async () => {
        const element = image.current;
        if (element === null || rect === null) {
            return;
        }
        setBusy(true);
        try {
            const canvas = document.createElement('canvas');
            canvas.width = rect.width;
            canvas.height = rect.height;
            const context = canvas.getContext('2d');
            if (context === null) {
                throw new Error('canvas');
            }
            context.drawImage(
                element,
                rect.x,
                rect.y,
                rect.width,
                rect.height,
                0,
                0,
                rect.width,
                rect.height,
            );

            const output = cropOutputType(media.mime_type);
            const blob = await new Promise<Blob | null>((resolve) =>
                canvas.toBlob(resolve, output.type, 0.92),
            );
            if (blob === null) {
                throw new Error('blob');
            }
            const file = new File([blob], croppedName(media.original_name, output.extension), {
                type: output.type,
            });
            const copy = await uploadFile(file, {
                folderId: media.folder_id,
                onProgress: (sent, total) =>
                    setProgress(total === 0 ? 0 : Math.round((sent / total) * 100)),
            });
            toast.success(t('media.crop.saved'));
            onSaved(copy);
        } catch (error) {
            const errors = validationErrors(error);
            toast.error(
                (errors === null ? undefined : Object.values(errors)[0]?.[0]) ??
                    serverMessage(error) ??
                    t('media.crop.failed'),
            );
        } finally {
            setBusy(false);
        }
    };

    const percent = (value: number, total: number) => `${(value / total) * 100}%`;

    return (
        <div className="space-y-4">
            <div
                role="radiogroup"
                aria-label={t('media.crop.aspect')}
                className="flex flex-wrap gap-1"
            >
                {ASPECTS.map((option) => (
                    <Button
                        key={option.key}
                        type="button"
                        size="sm"
                        role="radio"
                        aria-checked={aspect === option.key}
                        variant={aspect === option.key ? 'default' : 'outline'}
                        onClick={() => chooseAspect(option.key)}
                    >
                        {option.key === 'free'
                            ? t('media.crop.free')
                            : displayDigits(option.key, i18n.language)}
                    </Button>
                ))}
            </div>

            {/* Image pixels are not mirrored in RTL, so the frame is positioned left to right. */}
            <div dir="ltr" className="flex justify-center rounded-md bg-muted p-2">
                <div
                    data-crop-stage=""
                    className="relative inline-block touch-none select-none"
                    onPointerMove={onPointerMove}
                    onPointerUp={() => setDrag(null)}
                    onPointerCancel={() => setDrag(null)}
                >
                    <img
                        ref={image}
                        src={media.url}
                        alt={media.alt ?? ''}
                        crossOrigin="anonymous"
                        draggable={false}
                        onLoad={onLoad}
                        className="block max-h-[60vh] max-w-full"
                    />
                    {rect !== null && size !== null && (
                        <div
                            role="group"
                            tabIndex={0}
                            aria-roledescription={t('media.crop.frameRole')}
                            aria-label={t('media.crop.frameValue', {
                                width: formatNumber(rect.width, i18n.language),
                                height: formatNumber(rect.height, i18n.language),
                            })}
                            aria-describedby="crop-keyboard-hint"
                            onKeyDown={onKeyDown}
                            onPointerDown={startDrag('move')}
                            className={cn(
                                'absolute cursor-move border-2 border-white outline-none focus-visible:ring-2 focus-visible:ring-ring',
                                'shadow-[0_0_0_9999px_rgba(0,0,0,0.5)]',
                            )}
                            style={{
                                left: percent(rect.x, size.width),
                                top: percent(rect.y, size.height),
                                width: percent(rect.width, size.width),
                                height: percent(rect.height, size.height),
                            }}
                        >
                            {HANDLES.map(({ handle, x, y, cursor }) => (
                                <span
                                    key={handle}
                                    aria-hidden="true"
                                    onPointerDown={startDrag(handle)}
                                    className="absolute size-4 -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-white bg-primary"
                                    style={{ left: x, top: y, cursor }}
                                />
                            ))}
                        </div>
                    )}
                </div>
            </div>

            <p className="text-sm text-muted-foreground">
                {rect === null
                    ? t('table.loading')
                    : t('media.crop.frameValue', {
                          width: formatNumber(rect.width, i18n.language),
                          height: formatNumber(rect.height, i18n.language),
                      })}
                {' · '}
                <span id="crop-keyboard-hint">{t('media.crop.keyboard')}</span>
            </p>

            <DialogFooter>
                <Button type="button" variant="outline" onClick={onCancel} disabled={busy}>
                    {t('editor.cancel')}
                </Button>
                <Button type="button" onClick={() => void save()} disabled={busy || rect === null}>
                    {busy
                        ? t('media.crop.saving', { percent: formatNumber(progress, i18n.language) })
                        : t('media.crop.save')}
                </Button>
            </DialogFooter>
        </div>
    );
}
