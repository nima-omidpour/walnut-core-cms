<?php

declare(strict_types=1);

namespace App\Core\I18n\Http\Controllers;

use App\Core\I18n\Data\LanguageData;
use App\Core\I18n\Locale;
use App\Core\I18n\SiteLanguages;
use Illuminate\Http\JsonResponse;

/** GET /languages: the main language first, then the additional ones that are switched on. */
final class LanguageController
{
    public function __invoke(SiteLanguages $languages): JsonResponse
    {
        return new JsonResponse(['data' => array_map(
            fn (Locale $locale): array => LanguageData::fromLocale($locale)->toArray(),
            $languages->enabled(),
        )]);
    }
}
