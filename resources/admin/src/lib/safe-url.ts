/**
 * The URL scheme allow-list for links in blocks, the same check as the server's
 * App\Core\Content\Blocks\SafeUrl: `http://`, `https://`, `mailto:`, `tel:` and links on this
 * site (`/path`, `#anchor`, `?query`). Anything else (`javascript:`, `data:`, `vbscript:` in any
 * letter case) is refused, and so are control characters, which browsers drop from inside a
 * scheme (`java\tscript:`).
 */
export const MAX_URL_BYTES = 2048;

const ALLOWED = /^(https?:\/\/[^\s/?#]|mailto:|tel:|\/|#|\?)/i;
// eslint-disable-next-line no-control-regex
const CONTROL = /[\u0000-\u001F\u007F]/;

export function isSafeUrl(url: string): boolean {
    if (url === '' || new TextEncoder().encode(url).length > MAX_URL_BYTES || CONTROL.test(url)) {
        return false;
    }

    return ALLOWED.test(url.replace(/^ +/, ''));
}

/** A full http(s) address, such as a canonical URL (the server checks `url:http,https` too). */
export function isHttpUrl(url: string): boolean {
    return /^https?:\/\/[^\s/?#]/i.test(url) && isSafeUrl(url);
}
