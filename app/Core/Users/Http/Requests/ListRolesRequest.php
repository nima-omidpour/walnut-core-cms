<?php

declare(strict_types=1);

namespace App\Core\Users\Http\Requests;

use App\Core\Api\Http\Requests\ListRequest;

/**
 * GET /roles?filter[search]=&sort=-level&page[number]=&page[size]=
 * Filter and sort names are allow-listed in RoleController::index (unknown ones: 400).
 */
final class ListRolesRequest extends ListRequest
{
    protected function filterRules(): array
    {
        return [
            'filter.search' => ['sometimes', 'nullable', 'string', 'max:100'],
        ];
    }
}
