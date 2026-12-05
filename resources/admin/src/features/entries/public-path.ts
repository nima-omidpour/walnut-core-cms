import type { EntryType } from '../../types/generated';

/**
 * The public path of an entry, as the server builds it (app/Core/Content/Support/EntryUrl.php):
 * pages at `/{slug}`, flat whatever their parent; posts at `/blog/{slug}`. The page chosen as
 * the front page is served at `/` and its own path redirects there.
 */
export function publicPath(type: EntryType, slug: string): string {
    return type === 'post' ? `/blog/${slug}` : `/${slug}`;
}
