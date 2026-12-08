<?php

declare(strict_types=1);

namespace App\Core\Forms\Http\Requests;

use App\Core\Api\Http\Requests\ListRequest;

/** GET /forms/{form}/submissions?filter[search]=&sort=-created_at */
final class ListSubmissionsRequest extends ListRequest
{
    protected function filterRules(): array
    {
        return [
            'filter.search' => ['sometimes', 'nullable', 'string', 'max:200'],
        ];
    }
}
