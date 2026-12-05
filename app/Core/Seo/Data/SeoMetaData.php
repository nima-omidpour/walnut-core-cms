<?php

declare(strict_types=1);

namespace App\Core\Seo\Data;

use App\Core\Seo\Models\SeoMeta;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** The search engine fields of an entry or term; null fields use the defaults. */
#[TypeScript]
final class SeoMetaData extends Data
{
    public function __construct(
        public ?string $title,
        public ?string $description,
        public ?string $canonical,
        /** null (index, follow), `noindex,follow`, `index,nofollow` or `noindex,nofollow`. */
        public ?string $robots,
    ) {}

    public static function fromModel(?SeoMeta $seo): self
    {
        return new self(
            title: $seo?->title,
            description: $seo?->description,
            canonical: $seo?->canonical,
            robots: $seo?->robots,
        );
    }
}
