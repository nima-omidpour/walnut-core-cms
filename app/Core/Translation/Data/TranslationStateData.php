<?php

declare(strict_types=1);

namespace App\Core\Translation\Data;

use App\Core\I18n\Locale;
use App\Core\Translation\Enums\TranslationStatus;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** How one translation stands against the main language. */
#[TypeScript]
final class TranslationStateData extends Data
{
    public function __construct(
        public int $entry_id,
        public Locale $locale,
        /** The main language changed since; its texts here are behind. */
        public bool $outdated,
        /** Whether its texts were already translated automatically or marked as up to date. */
        public bool $translated,
        public ?TranslationStatus $status,
        /** Why the last automatic translation failed, in the admin's language. */
        public ?string $error,
    ) {}
}
