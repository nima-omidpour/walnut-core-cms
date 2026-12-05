<?php

declare(strict_types=1);

namespace App\Core\Seo;

use App\Core\Content\Blocks\Media\MediaImage;

/**
 * Everything `<x-seo>` prints in a public page's `<head>` (docs/07): title, description,
 * canonical, robots, Open Graph and Twitter tags, and the structured data. Built by
 * {@see Actions\BuildSeoPage}; modules may change it through the `seo.page` filter.
 */
final readonly class SeoPage
{
    /**
     * @param  string  $title  the whole `<title>`
     * @param  string|null  $robots  null is the default (index, follow) and prints nothing
     * @param  string  $socialTitle  og:title, without the site name
     * @param  string  $type  og:type: `website` or `article`
     * @param  list<array<string, mixed>>  $schema  schema.org nodes, printed together as one JSON-LD `@graph`
     */
    public function __construct(
        public string $title,
        public ?string $description,
        public ?string $canonical,
        public ?string $robots,
        public string $socialTitle,
        public string $type = 'website',
        public ?MediaImage $image = null,
        public ?string $publishedTime = null,
        public ?string $modifiedTime = null,
        public array $schema = [],
    ) {}

    /** The robots value as printed: `noindex,follow` becomes `noindex, follow`. */
    public function robotsContent(): ?string
    {
        return $this->robots === null ? null : str_replace(',', ', ', $this->robots);
    }
}
