<?php

declare(strict_types=1);

namespace App\Core\Seo\Data;

use App\Core\Seo\Models\SeoMeta;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The search engine fields of an entry or term; null fields use the defaults. A title set here
 * is the page's whole `<title>` (no site name is added).
 */
#[TypeScript]
final class SeoMetaData extends Data
{
    public function __construct(
        public ?string $title,
        public ?string $description,
        public ?string $canonical,
        /** null (index, follow), `noindex,follow`, `index,nofollow` or `noindex,nofollow`. */
        public ?string $robots,
        /** The social sharing image (media id); null uses the featured image, then the site default. */
        public ?int $og_image_id,
    ) {}

    public static function fromModel(?SeoMeta $seo): self
    {
        return new self(
            title: $seo?->title,
            description: $seo?->description,
            canonical: $seo?->canonical,
            robots: $seo?->robots,
            og_image_id: $seo?->og_image_id,
        );
    }

    /**
     * From the `seo` of an autosaved copy, which holds the same keys.
     *
     * @param  array<string, mixed>|null  $seo
     */
    public static function fromArray(?array $seo): self
    {
        $text = fn (string $key): ?string => is_string($seo[$key] ?? null) && $seo[$key] !== '' ? $seo[$key] : null;
        $image = $seo['og_image_id'] ?? null;

        return new self(
            title: $text('title'),
            description: $text('description'),
            canonical: $text('canonical'),
            robots: $text('robots'),
            og_image_id: is_int($image) ? $image : null,
        );
    }
}
