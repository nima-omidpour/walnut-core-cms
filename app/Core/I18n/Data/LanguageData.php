<?php

declare(strict_types=1);

namespace App\Core\I18n\Data;

use App\Core\I18n\Locale;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A language of the public site (ADR 0020). */
#[TypeScript]
final class LanguageData extends Data
{
    public function __construct(
        public Locale $code,
        /** Its name in the language itself. */
        public string $label,
        public bool $rtl,
        /** The main language, whose addresses have no prefix. */
        public bool $main,
    ) {}

    public static function fromLocale(Locale $locale): self
    {
        return new self($locale, $locale->label(), $locale->isRtl(), $locale->isDefault());
    }
}
