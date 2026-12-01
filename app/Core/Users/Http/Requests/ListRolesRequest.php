<?php

declare(strict_types=1);

namespace App\Core\Users\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * GET /roles?filter[search]=&sort=-level&page[number]=&page[size]=
 */
final class ListRolesRequest extends FormRequest
{
    public const SORTS = ['name', 'level', 'created_at'];

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'filter' => ['sometimes', 'array'],
            'filter.search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'sort' => ['sometimes', 'string', Rule::in([...self::SORTS, ...array_map(fn (string $s): string => '-'.$s, self::SORTS)])],
            'page' => ['sometimes', 'array'],
            'page.number' => ['sometimes', 'integer', 'min:1'],
            'page.size' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }
}
