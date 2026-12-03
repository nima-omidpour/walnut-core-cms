<?php

declare(strict_types=1);

namespace App\Core\Content\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * The allow-list HTML sanitiser for raw HTML in content (the HTML block), on symfony/html-sanitizer
 * (MIT; docs/07: never HTMLPurifier, which is LGPL). It runs when the block is saved and again
 * before it is rendered.
 *
 * Kept: the W3C "safe" elements and attributes (text, headings, lists, tables, images, links,
 * `id`, `dir`, ...), `class` on any element, and `<iframe>` with an https `src`.
 * Removed: scripts, event handlers (`on*`), `style`, forms, `srcdoc`, and any URL whose scheme is
 * not allowed: links take `http`, `https`, `mailto`, `tel` and relative paths; images and frames
 * take `https` and relative paths. `javascript:`, `data:` and `vbscript:` are dropped in any
 * case and with any entity encoding, because the parser decodes before the URL is checked.
 * Every link gets `rel="noopener noreferrer"`.
 */
final class ContentHtmlSanitizer
{
    public const MAX_INPUT_LENGTH = 100_000;

    private readonly HtmlSanitizer $sanitizer;

    public function __construct()
    {
        $config = (new HtmlSanitizerConfig)
            ->allowSafeElements()
            ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
            ->allowRelativeLinks()
            ->allowMediaSchemes(['https'])
            ->allowRelativeMedias()
            ->allowElement('iframe', ['src', 'title', 'width', 'height', 'allow', 'allowfullscreen', 'loading', 'referrerpolicy'])
            // Classes let the theme's CSS style the HTML.
            ->allowAttribute('class', '*')
            ->forceAttribute('a', 'rel', 'noopener noreferrer')
            ->withMaxInputLength(self::MAX_INPUT_LENGTH);

        $this->sanitizer = new HtmlSanitizer($config);
    }

    /** Safe HTML for the body of a page. */
    public function sanitize(string $html): string
    {
        return $this->sanitizer->sanitize($html);
    }
}
