<?php

declare(strict_types=1);

namespace App\Core\Installer\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Installer forms. The setup token (checked by RequireSetupToken) is the authorisation; there is
 * no user yet. Messages are given here because the installer runs before any language setting.
 */
abstract class InstallerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => __('Fill in :attribute.'),
            'string' => __(':attribute must be text.'),
            'max' => __(':attribute is too long.'),
            'integer' => __(':attribute must be a number.'),
            'between' => __(':attribute must be between :min and :max.'),
            'email' => __(':attribute is not a valid email address.'),
            'url' => __(':attribute must be a full address starting with http:// or https://.'),
            'confirmed' => __('The two passwords do not match.'),
            'regex' => __(':attribute has characters that are not allowed.'),
            'not_regex' => __(':attribute has characters that are not allowed.'),
        ];
    }
}
