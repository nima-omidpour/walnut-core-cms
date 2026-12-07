<?php

declare(strict_types=1);

namespace App\Core\Themes\Actions;

use App\Core\Settings\Actions\SaveSettingsGroup;
use App\Core\Settings\Groups\AppearanceSettings;
use App\Core\Settings\SettingsManager;
use App\Core\Themes\ThemeManager;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Saves some settings of the active theme. Every value is checked against the theme's
 * declaration; null (or the default itself) forgets the stored value. The change is logged and
 * clears the page cache (settings).
 */
final class SaveThemeSettings
{
    public function __construct(
        private readonly ThemeManager $themes,
        private readonly SettingsManager $settings,
        private readonly SaveSettingsGroup $save,
    ) {}

    /**
     * @param  string  $theme  the theme the values were typed for
     * @param  array<array-key, mixed>  $values  setting key => value or null
     *
     * @throws ValidationException when the theme is no longer active or a value does not fit
     */
    public function handle(User $actor, string $theme, array $values): void
    {
        $active = $this->themes->active()?->slug;

        if ($active === null || $theme !== $active) {
            throw ValidationException::withMessages([
                'theme' => [__('The active theme has changed. Reload the page and try again.')],
            ]);
        }

        $schema = $this->themes->settings();
        $all = $this->settings->get(AppearanceSettings::name(), 'theme_settings');
        $all = is_array($all) ? $all : [];
        $stored = is_array($all[$active] ?? null) ? $all[$active] : [];
        $errors = [];

        foreach ($values as $key => $value) {
            $setting = $schema[$key] ?? null;

            if ($setting === null) {
                $errors["values.{$key}"] = [__('This theme has no such setting.')];

                continue;
            }

            // An emptied text field arrives as null (Laravel converts empty strings).
            if ($value === null && $setting->type === 'text') {
                $value = '';
            }

            if ($value === null || $value === $setting->default) {
                unset($stored[$key]);
            } elseif ($setting->accepts($value)) {
                $stored[$key] = $value;
            } else {
                $errors["values.{$key}"] = [__('This value is not valid.')];
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        // Settings the theme no longer declares are dropped.
        $stored = array_intersect_key($stored, $schema);

        if ($stored === []) {
            unset($all[$active]);
        } else {
            $all[$active] = $stored;
        }

        $this->save->handle($actor, AppearanceSettings::name(), ['theme_settings' => $all]);
    }
}
