<?php

declare(strict_types=1);

namespace App\Core\Auth\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * PATCH /me. Only the language: name, email, roles and the password are changed on the users
 * screen, with its permission and a password confirmation.
 */
final class UpdateMeRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var User $user */
        $user = $this->user();

        return $user->can('updateOwnLanguage', $user);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'locale' => ['required', 'string', Rule::in(['fa', 'en'])],
        ];
    }

    /**
     * @return 'fa'|'en'
     */
    public function locale(): string
    {
        return $this->validated('locale') === 'en' ? 'en' : 'fa';
    }
}
