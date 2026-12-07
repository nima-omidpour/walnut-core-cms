<?php

declare(strict_types=1);

namespace App\Core\Users\Http\Requests;

use App\Core\Modules\PermissionRegistry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreRoleRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50', Rule::unique('roles', 'name')],
            'level' => ['required', 'integer', 'min:1', 'max:99'],
            'permissions' => ['present', 'array'],
            'permissions.*' => ['string', 'distinct', Rule::in(app(PermissionRegistry::class)->all())],
            'requires_two_factor' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array{name: string, level: int, permissions: list<string>, requires_two_factor: bool}
     */
    public function roleData(): array
    {
        $data = $this->validated();

        return [
            'name' => (string) $data['name'],
            'level' => (int) $data['level'],
            'permissions' => array_values(array_map('strval', $data['permissions'])),
            'requires_two_factor' => (bool) ($data['requires_two_factor'] ?? false),
        ];
    }
}
