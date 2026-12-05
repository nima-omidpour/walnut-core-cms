<?php

declare(strict_types=1);

namespace App\Core\Settings\Http\Requests;

use App\Core\Settings\SettingsRegistry;
use Illuminate\Foundation\Http\FormRequest;

/**
 * PATCH /settings/{group}: `values` holds only the keys to change. The `array:` rule refuses
 * keys outside the group, and each value follows its definition's rules (the manager checks
 * them again before saving).
 */
final class UpdateSettingsRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $definitions = app(SettingsRegistry::class)->definitions((string) $this->route('group'));

        $rules = [
            'values' => ['required', 'array:'.implode(',', array_keys($definitions))],
        ];
        foreach ($definitions as $key => $definition) {
            $rules["values.$key"] = ['sometimes', ...$definition->validationRules()];
        }

        return $rules;
    }

    /**
     * @return array<string, mixed>
     */
    public function values(): array
    {
        /** @var array<string, mixed> $values */
        $values = $this->validated('values', []);

        return $values;
    }
}
