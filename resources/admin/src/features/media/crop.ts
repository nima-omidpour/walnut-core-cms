/**
 * Crop geometry, in the image's own pixels (not screen pixels). Pure functions: the cropper
 * component turns pointer and keyboard input into calls to these.
 */

export type Rect = { x: number; y: number; width: number; height: number };
export type Size = { width: number; height: number };
export type Handle = 'nw' | 'ne' | 'sw' | 'se';

/** The smallest crop, in image pixels. */
export const MIN_CROP = 16;

/** Aspect ratio presets: null is free. */
export const ASPECTS: { key: string; ratio: number | null }[] = [
    { key: 'free', ratio: null },
    { key: '1:1', ratio: 1 },
    { key: '4:3', ratio: 4 / 3 },
    { key: '3:2', ratio: 3 / 2 },
    { key: '16:9', ratio: 16 / 9 },
];

const clamp = (value: number, min: number, max: number) => Math.min(max, Math.max(min, value));

/** Whole pixels, inside the image, at least MIN_CROP (or the whole image when it is smaller). */
export function normalizeRect(rect: Rect, image: Size): Rect {
    const minWidth = Math.min(MIN_CROP, image.width);
    const minHeight = Math.min(MIN_CROP, image.height);
    const width = Math.round(clamp(rect.width, minWidth, image.width));
    const height = Math.round(clamp(rect.height, minHeight, image.height));
    return {
        x: Math.round(clamp(rect.x, 0, image.width - width)),
        y: Math.round(clamp(rect.y, 0, image.height - height)),
        width,
        height,
    };
}

/** The largest crop of this aspect ratio, centred in the image; the whole image when free. */
export function initialRect(image: Size, ratio: number | null): Rect {
    if (ratio === null) {
        return { x: 0, y: 0, width: image.width, height: image.height };
    }
    let width = image.width;
    let height = width / ratio;
    if (height > image.height) {
        height = image.height;
        width = height * ratio;
    }
    return normalizeRect(
        { x: (image.width - width) / 2, y: (image.height - height) / 2, width, height },
        image,
    );
}

/** Moves the crop by (dx, dy), keeping it inside the image. */
export function moveRect(rect: Rect, dx: number, dy: number, image: Size): Rect {
    return normalizeRect({ ...rect, x: rect.x + dx, y: rect.y + dy }, image);
}

/**
 * Drags one corner by (dx, dy); the opposite corner stays where it is. With a ratio the height
 * follows the width. The result stays inside the image.
 */
export function resizeRect(
    rect: Rect,
    handle: Handle,
    dx: number,
    dy: number,
    ratio: number | null,
    image: Size,
): Rect {
    const west = handle === 'nw' || handle === 'sw';
    const north = handle === 'nw' || handle === 'ne';

    // The fixed corner, and how far the moving corner may go.
    const fixedX = west ? rect.x + rect.width : rect.x;
    const fixedY = north ? rect.y + rect.height : rect.y;
    const maxWidth = west ? fixedX : image.width - fixedX;
    const maxHeight = north ? fixedY : image.height - fixedY;

    let width = clamp(rect.width + (west ? -dx : dx), Math.min(MIN_CROP, maxWidth), maxWidth);
    let height = clamp(rect.height + (north ? -dy : dy), Math.min(MIN_CROP, maxHeight), maxHeight);

    if (ratio !== null) {
        height = width / ratio;
        if (height > maxHeight) {
            height = maxHeight;
            width = height * ratio;
        }
    }

    return normalizeRect(
        {
            x: west ? fixedX - width : fixedX,
            y: north ? fixedY - height : fixedY,
            width,
            height,
        },
        image,
    );
}

/** The type a cropped copy is saved as: JPEG, PNG and WebP stay as they are, anything else is PNG. */
export function cropOutputType(mime: string | null): { type: string; extension: string } {
    switch (mime) {
        case 'image/jpeg':
            return { type: 'image/jpeg', extension: 'jpg' };
        case 'image/webp':
            return { type: 'image/webp', extension: 'webp' };
        default:
            return { type: 'image/png', extension: 'png' };
    }
}

/** The file name of a cropped copy: "photo.jpg" becomes "photo-crop.jpg". */
export function croppedName(originalName: string, extension: string): string {
    const dot = originalName.lastIndexOf('.');
    const base = dot > 0 ? originalName.slice(0, dot) : originalName;
    return `${base || 'image'}-crop.${extension}`;
}
