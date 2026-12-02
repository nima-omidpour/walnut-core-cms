/**
 * Turns a pasted video address into the provider and video id the video block stores
 * (docs/07: never embed code). The id shapes match the server's VideoProviders::KNOWN.
 */
export type VideoRef = { provider: string; id: string };

const ID_PATTERNS: Record<string, RegExp> = {
    aparat: /^[A-Za-z0-9]{4,16}$/,
    youtube: /^[A-Za-z0-9_-]{11}$/,
    vimeo: /^[0-9]{5,12}$/,
};

export function parseVideoUrl(input: string): VideoRef | null {
    let url: URL;
    try {
        url = new URL(input.trim());
    } catch {
        return null;
    }
    if (url.protocol !== 'https:' && url.protocol !== 'http:') {
        return null;
    }

    const host = url.hostname.toLowerCase().replace(/^(www\.|m\.)/, '');
    const parts = url.pathname.split('/').filter((part) => part !== '');
    let ref: VideoRef | null = null;

    if (host === 'aparat.com') {
        // /v/{hash} or /video/video/embed/videohash/{hash}/vt/frame
        const hashIndex = parts.indexOf('videohash');
        const id = parts[0] === 'v' ? parts[1] : hashIndex >= 0 ? parts[hashIndex + 1] : undefined;
        ref = id === undefined ? null : { provider: 'aparat', id };
    } else if (host === 'youtube.com' || host === 'youtube-nocookie.com') {
        const id =
            parts[0] === 'watch'
                ? (url.searchParams.get('v') ?? undefined)
                : ['embed', 'shorts', 'live'].includes(parts[0] ?? '')
                  ? parts[1]
                  : undefined;
        ref = id === undefined ? null : { provider: 'youtube', id };
    } else if (host === 'youtu.be') {
        ref = parts[0] === undefined ? null : { provider: 'youtube', id: parts[0] };
    } else if (host === 'vimeo.com') {
        ref = parts[0] === undefined ? null : { provider: 'vimeo', id: parts[0] };
    } else if (host === 'player.vimeo.com' && parts[0] === 'video') {
        ref = parts[1] === undefined ? null : { provider: 'vimeo', id: parts[1] };
    }

    return ref !== null && ID_PATTERNS[ref.provider]?.test(ref.id) === true ? ref : null;
}

/** The provider's page for a stored video, shown in the address field. */
export function videoPageUrl(provider: string, id: string): string {
    switch (provider) {
        case 'aparat':
            return `https://www.aparat.com/v/${id}`;
        case 'youtube':
            return `https://www.youtube.com/watch?v=${id}`;
        case 'vimeo':
            return `https://vimeo.com/${id}`;
        default:
            return '';
    }
}
