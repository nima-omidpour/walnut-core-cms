<?php

declare(strict_types=1);

namespace App\Core\Themes\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class ActivateThemeRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'theme' => ['required', 'string', 'max:50'],
        ];
    }
}
