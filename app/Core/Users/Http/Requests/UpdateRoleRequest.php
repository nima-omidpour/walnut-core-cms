<?php

declare(strict_types=1);

namespace App\Core\Users\Http\Requests;

use App\Core\Api\Support\ItemRules;
use App\Core\Modules\PermissionRegistry;
use App\Core\Users\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateRoleRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        /** @var Role $role */
        $role = $this->route('role');
        $known = app(PermissionRegistry::class)->all();

        return [
            'name' => ['sometimes', 'string', 'max:50', Rule::unique('roles', 'name')->ignore($role->id)],
            'level' => ['sometimes', 'integer', 'min:1', 'max:99'],
            'permissions' => ['sometimes', 'array', 'max:'.count($known)],
            ...ItemRules::upTo($this->input('permissions'), count($known), ['permissions.*' => ['string', 'distinct', Rule::in($known)]]),
            'requires_two_factor' => ['sometimes', 'boolean'],
            'updated_at' => ['sometimes', 'nullable', 'date'],
        ];
    }

    /**
     * @return array{name?: string, level?: int, permissions?: list<string>, requires_two_factor?: bool, updated_at?: string|null}
     */
    public function roleData(): array
    {
        $data = $this->validated();

        if (isset($data['permissions'])) {
            $data['permissions'] = array_values(array_map('strval', $data['permissions']));
        }

        if (isset($data['requires_two_factor'])) {
            $data['requires_two_factor'] = (bool) $data['requires_two_factor'];
        }

        /** @var array{name?: string, level?: int, permissions?: list<string>, requires_two_factor?: bool, updated_at?: string|null} $data */
        return $data;
    }
}
