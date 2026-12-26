<?php

declare(strict_types=1);

namespace App\Core\Content\Data;

use App\Core\Content\Models\TermTranslation;
use App\Core\I18n\Locale;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A term's texts in an additional language (ADR 0020). */
#[TypeScript]
final class TermTranslationData extends Data
{
    public function __construct(
        public Locale $locale,
        public string $name,
        public string $slug,
        public ?string $description,
    ) {}

    public static function fromModel(TermTranslation $translation): self
    {
        return new self($translation->locale, $translation->name, $translation->slug, $translation->description);
    }
}
