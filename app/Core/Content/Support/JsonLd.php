<?php

declare(strict_types=1);

namespace App\Core\Content\Support;

use Illuminate\Support\HtmlString;

/**
 * Structured data (schema.org JSON-LD) for a `<script type="application/ld+json">` tag (docs/07).
 * `<`, `>`, `&`, `'` and `"` are written as \u escapes, so text such as `</script>` in a title
 * cannot end the script tag or open a new one. Persian text stays readable (not \u escaped).
 */
final class JsonLd
{
    public const FLAGS = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR;

    /**
     * @param  array<string, mixed>  $data
     */
    public static function encode(array $data): string
    {
        return json_encode($data, self::FLAGS);
    }

    /**
     * The whole script tag, for `{{ }}` in a Blade view.
     *
     * @param  array<string, mixed>  $data
     */
    public static function script(array $data): HtmlString
    {
        return new HtmlString('<script type="application/ld+json">'.self::encode($data).'</script>');
    }
}
