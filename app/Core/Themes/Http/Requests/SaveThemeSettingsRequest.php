<?php

declare(strict_types=1);

namespace App\Core\Themes\Http\Requests;

use App\Core\Themes\ThemeSetting;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Shape only: each value is checked against the theme's declaration in SaveThemeSettings.
 */
final class SaveThemeSettingsRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'theme' => ['required', 'string', 'max:50'],
            'values' => ['required', 'array', 'max:'.ThemeSetting::MAX_SETTINGS],
        ];
    }

    /**
     * @return array<array-key, mixed>
     */
    public function values(): array
    {
        $values = $this->validated('values');

        return is_array($values) ? $values : [];
    }
}
