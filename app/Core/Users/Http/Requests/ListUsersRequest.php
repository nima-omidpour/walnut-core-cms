<?php

declare(strict_types=1);

namespace App\Core\Users\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * GET /users?filter[search]=&filter[role]=&filter[is_active]=&sort=-created_at&page[number]=&page[size]=
 * Sort and filter names are allow-listed (docs/04).
 */
final class ListUsersRequest extends FormRequest
{
    public const SORTS = ['name', 'email', 'created_at', 'last_login_at'];

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'filter' => ['sometimes', 'array'],
            'filter.search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'filter.role' => ['sometimes', 'nullable', 'integer'],
            'filter.is_active' => ['sometimes', 'nullable', 'boolean'],
            'sort' => ['sometimes', 'string', Rule::in([...self::SORTS, ...array_map(fn (string $s): string => '-'.$s, self::SORTS)])],
            'page' => ['sometimes', 'array'],
            'page.number' => ['sometimes', 'integer', 'min:1'],
            'page.size' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }
}
