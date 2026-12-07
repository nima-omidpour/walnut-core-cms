<?php

declare(strict_types=1);

namespace App\Core\Themes\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** The appearance screen: the themes on the server and the active theme's settings. */
#[TypeScript]
final class AppearanceData extends Data
{
    /**
     * @param  list<ThemeData>  $themes
     * @param  string|null  $active  the theme in use; null when only the core views are
     * @param  list<ThemeSettingData>  $settings  of the active theme
     * @param  list<string>  $problems  why the chosen theme is not the one in use
     */
    public function __construct(
        public array $themes,
        public ?string $active,
        public array $settings,
        public array $problems,
    ) {}
}
