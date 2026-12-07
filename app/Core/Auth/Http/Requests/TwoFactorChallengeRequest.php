<?php

declare(strict_types=1);

namespace App\Core\Auth\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The second sign-in step: a code from the app, or a recovery code.
 */
final class TwoFactorChallengeRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'code' => ['nullable', 'required_without:recovery_code', 'string', 'max:20'],
            'recovery_code' => ['nullable', 'string', 'max:50'],
            'trust_device' => ['sometimes', 'boolean'],
        ];
    }
}
