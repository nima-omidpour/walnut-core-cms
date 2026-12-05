<?php

declare(strict_types=1);

namespace App\Core\Redirects\Http\Requests;

use App\Core\Api\Http\Requests\ListRequest;

/** GET /redirects?filter[search]=&filter[status_code]=&sort=-hits */
final class ListRedirectsRequest extends ListRequest
{
    protected function filterRules(): array
    {
        return [
            'filter.search' => ['sometimes', 'nullable', 'string', 'max:200'],
            'filter.status_code' => ['sometimes', 'nullable', 'integer'],
        ];
    }
}
