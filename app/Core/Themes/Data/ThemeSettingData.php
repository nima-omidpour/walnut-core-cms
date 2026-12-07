<?php

declare(strict_types=1);

namespace App\Core\Themes\Data;

use App\Core\Themes\ThemeSetting;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** One setting of the active theme with its current value. */
#[TypeScript]
final class ThemeSettingData extends Data
{
    /**
     * @param  string  $type  color, select, text or boolean
     * @param  list<ThemeOptionData>  $options  the choices of a select
     */
    public function __construct(
        public string $key,
        public string $type,
        public string $label,
        public string|bool $default,
        public string|bool $value,
        public array $options,
    ) {}

    public static function fromSetting(ThemeSetting $setting, string|bool $value): self
    {
        $options = [];
        foreach ($setting->options as $option => $label) {
            $options[] = new ThemeOptionData((string) $option, $label);
        }

        return new self($setting->key, $setting->type, $setting->label, $setting->default, $value, $options);
    }
}
