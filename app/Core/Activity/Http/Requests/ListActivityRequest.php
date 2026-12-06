<?php

declare(strict_types=1);

namespace App\Core\Activity\Http\Requests;

use App\Core\Activity\Support\ActivityLog;
use App\Core\Api\Http\Requests\ListRequest;
use Illuminate\Validation\Rule;

/** GET /activity?filter[causer_id]=&filter[log_name]=&filter[period]=&sort=-created_at */
final class ListActivityRequest extends ListRequest
{
    /** How far back the period filter reaches; `all` (no filter) is the default. */
    public const PERIODS = ['today', '7d', '30d', '90d'];

    protected function filterRules(): array
    {
        return [
            'filter.causer_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'filter.log_name' => ['sometimes', 'nullable', 'string', Rule::in(ActivityLog::MODULES)],
            'filter.period' => ['sometimes', 'nullable', 'string', Rule::in(self::PERIODS)],
        ];
    }
}
