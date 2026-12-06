<?php

declare(strict_types=1);

namespace App\Core\Site\View;

use App\Core\Content\Blocks\Media\MediaImage;

/**
 * One entry in a public list (blog, archives, search), ready for a template: every value is
 * plain text or a URL, so `{{ }}` escaping is all a theme needs.
 */
final readonly class EntryCard
{
    public function __construct(
        public string $title,
        public string $url,
        public ?string $excerpt,
        /** Display date (Jalali with Persian digits in Persian), or null for pages without one. */
        public ?string $date,
        /** For `<time datetime>`. */
        public ?string $datetime,
        public ?string $authorName,
        public ?string $authorUrl,
        public ?MediaImage $image,
        /** The content type's name: `post`, `page` or a custom type. */
        public string $type,
    ) {}
}
