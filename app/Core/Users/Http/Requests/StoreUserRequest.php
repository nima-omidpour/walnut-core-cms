<?php

declare(strict_types=1);

namespace App\Core\Users\Http\Requests;

use App\Core\Api\Support\ItemRules;
use App\Core\Auth\Rules\PasswordPolicy;
use App\Core\Auth\Support\LoginIdentifier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreUserRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => is_string($this->input('email')) ? mb_strtolower(trim($this->input('email'))) : $this->input('email'),
            'mobile' => $this->normalisedMobile(),
        ]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'mobile' => ['nullable', 'string', 'regex:/^09\d{9}$/', Rule::unique('users', 'mobile')],
            'locale' => ['sometimes', 'string', Rule::in(['fa', 'en'])],
            'is_active' => ['sometimes', 'boolean'],
            'password' => ['required', 'string', new PasswordPolicy],
            'roles' => ['required', 'array', 'min:1', 'max:50'],
            ...ItemRules::upTo($this->input('roles'), 50, ['roles.*' => ['integer', 'distinct', Rule::exists('roles', 'id')]]),
        ];
    }

    /**
     * Validated input with defaults applied.
     *
     * @return array{name: string, email: string, mobile: string|null, locale: string, password: string, is_active: bool, roles: list<int>}
     */
    public function userData(): array
    {
        $data = $this->validated();

        return [
            'name' => (string) $data['name'],
            'email' => (string) $data['email'],
            'mobile' => isset($data['mobile']) ? (string) $data['mobile'] : null,
            'locale' => (string) ($data['locale'] ?? 'fa'),
            'password' => (string) $data['password'],
            'is_active' => (bool) ($data['is_active'] ?? true),
            'roles' => array_values(array_map('intval', $data['roles'])),
        ];
    }

    private function normalisedMobile(): mixed
    {
        $mobile = $this->input('mobile');

        if (! is_string($mobile) || trim($mobile) === '') {
            return null;
        }

        return LoginIdentifier::normaliseMobile($mobile) ?? $mobile;
    }
}
