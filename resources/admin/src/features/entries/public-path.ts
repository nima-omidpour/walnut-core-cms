import type { Locale } from '../../types/generated';
import { typePrefix, type EntryType } from '../content-types/api';
import { languagePrefix } from '../languages/api';

/**
 * The public path of an entry, as the server builds it (app/Core/Content/Support/EntryUrl.php):
 * pages at `/{slug}`, flat whatever their parent; posts at `/blog/{slug}`; entries of a module's
 * type at `/{prefix}/{slug}` (task 3.2). The page chosen as the front page is served at `/` and
 * its own path redirects there. Outside the main language a path starts with the language
 * (`/ar/...`, ADR 0020).
 */
export function publicPath(type: EntryType, slug: string, locale?: Locale): string {
    const prefix = typePrefix(type);
    return `${languagePrefix(locale)}${prefix === null ? '' : `/${prefix}`}/${slug}`;
}
