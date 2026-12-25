<?php

declare(strict_types=1);

namespace App\Core\Users\Http\Requests;

use App\Core\Api\Support\ItemRules;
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
        $known = app(PermissionRegistry::class)->all();

        return [
            'name' => ['required', 'string', 'max:50', Rule::unique('roles', 'name')],
            'level' => ['required', 'integer', 'min:1', 'max:99'],
            'permissions' => ['present', 'array', 'max:'.count($known)],
            ...ItemRules::upTo($this->input('permissions'), count($known), ['permissions.*' => ['string', 'distinct', Rule::in($known)]]),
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
