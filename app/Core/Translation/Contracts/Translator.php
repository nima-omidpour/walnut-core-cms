<?php

declare(strict_types=1);

namespace App\Core\Translation\Contracts;

use App\Core\I18n\Locale;
use App\Core\Translation\Exceptions\TranslationFailed;

/** A service that translates short texts. */
interface Translator
{
    /**
     * @param  array<int|string, array{text: string, max: int|null}>  $texts
     * @return array<int|string, string> by the same keys; a text the service left out is missing
     *
     * @throws TranslationFailed
     */
    public function translate(array $texts, Locale $from, Locale $to): array;
}
