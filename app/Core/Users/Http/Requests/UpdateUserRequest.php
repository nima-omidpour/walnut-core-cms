<?php

declare(strict_types=1);

namespace App\Core\Users\Http\Requests;

use App\Core\Api\Support\ItemRules;
use App\Core\Auth\Rules\PasswordPolicy;
use App\Core\Auth\Support\LoginIdentifier;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateUserRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $merge = [];

        if (is_string($this->input('email'))) {
            $merge['email'] = mb_strtolower(trim($this->input('email')));
        }

        if ($this->has('mobile')) {
            $mobile = $this->input('mobile');
            $merge['mobile'] = is_string($mobile) && trim($mobile) !== ''
                ? (LoginIdentifier::normaliseMobile($mobile) ?? $mobile)
                : null;
        }

        $this->merge($merge);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        /** @var User $target */
        $target = $this->route('user');

        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($target->id)],
            'mobile' => ['sometimes', 'nullable', 'string', 'regex:/^09\d{9}$/', Rule::unique('users', 'mobile')->ignore($target->id)],
            'locale' => ['sometimes', 'string', Rule::in(['fa', 'en'])],
            'is_active' => ['sometimes', 'boolean'],
            'password' => ['sometimes', 'string', new PasswordPolicy],
            'roles' => ['sometimes', 'array', 'min:1', 'max:50'],
            ...ItemRules::upTo($this->input('roles'), 50, ['roles.*' => ['integer', 'distinct', Rule::exists('roles', 'id')]]),
            // The updated_at the client loaded; a different current value means a 409 edit conflict.
            'updated_at' => ['sometimes', 'nullable', 'date'],
        ];
    }

    /**
     * @return array{name?: string, email?: string, mobile?: string|null, locale?: string, password?: string, is_active?: bool, roles?: list<int>, updated_at?: string|null}
     */
    public function userData(): array
    {
        $data = $this->validated();

        if (isset($data['roles'])) {
            $data['roles'] = array_values(array_map('intval', $data['roles']));
        }

        /** @var array{name?: string, email?: string, mobile?: string|null, locale?: string, password?: string, is_active?: bool, roles?: list<int>, updated_at?: string|null} $data */
        return $data;
    }
}
