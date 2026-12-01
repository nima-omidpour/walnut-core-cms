<?php

declare(strict_types=1);

namespace App\Core\Users\Http\Requests;

use App\Core\Api\Http\Requests\ListRequest;

/**
 * GET /users?filter[search]=&filter[role]=&filter[is_active]=&sort=-created_at&page[number]=&page[size]=
 * Filter and sort names are allow-listed in UserController::index (unknown ones: 400).
 */
final class ListUsersRequest extends ListRequest
{
    protected function filterRules(): array
    {
        return [
            'filter.search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'filter.role' => ['sometimes', 'nullable', 'integer'],
            'filter.is_active' => ['sometimes', 'nullable', 'boolean'],
        ];
    }
}
