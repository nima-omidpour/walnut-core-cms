<?php

declare(strict_types=1);

namespace App\Core\Redirects\Http\Requests;

use App\Core\Api\Http\Requests\ListRequest;

/** GET /not-found-log?filter[search]=&sort=-hits */
final class ListNotFoundLogRequest extends ListRequest
{
    protected function filterRules(): array
    {
        return [
            'filter.search' => ['sometimes', 'nullable', 'string', 'max:200'],
        ];
    }
}
