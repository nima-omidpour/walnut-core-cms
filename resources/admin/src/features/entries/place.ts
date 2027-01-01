import { toLatinDigits } from '../../lib/digits';

export type Place = { latitude: number; longitude: number };

/** Reads "37.2808, 49.5832" as map sites copy it, in any digits; null for anything else. */
export function readPlace(value: unknown): Place | null {
    if (typeof value !== 'string') {
        return null;
    }
    const match = /^\(?\s*(-?\d{1,3}(?:\.\d+)?)\s*[,;\s]\s*(-?\d{1,3}(?:\.\d+)?)\s*\)?$/.exec(
        toLatinDigits(value.trim()),
    );
    if (match === null) {
        return null;
    }
    const [latitude, longitude] = [Number(match[1]), Number(match[2])];
    return Math.abs(latitude) <= 90 && Math.abs(longitude) <= 180 ? { latitude, longitude } : null;
}

/** Five decimals are about one metre. */
export function writePlace({ latitude, longitude }: Place): string {
    return `${latitude.toFixed(5)}, ${longitude.toFixed(5)}`;
}
