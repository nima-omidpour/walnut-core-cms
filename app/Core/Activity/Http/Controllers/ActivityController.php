<?php

declare(strict_types=1);

namespace App\Core\Activity\Http\Controllers;

use App\Core\Activity\Http\Requests\ListActivityRequest;
use App\Core\Activity\Http\Resources\ActivityResource;
use App\Core\Api\Support\Pagination;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Spatie\Activitylog\Models\Activity;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

/**
 * The activity screen's list (docs/04). Read-only; authorised by `can:` middleware
 * (ActivityPolicy, activity.view). Periods start at midnight in Tehran, the day Iranian admins use.
 */
final class ActivityController
{
    private const DAY_TIMEZONE = 'Asia/Tehran';

    public function index(ListActivityRequest $request): AnonymousResourceCollection
    {
        $query = QueryBuilder::for(Activity::query()->with('causer'), $request)
            ->allowedFilters(
                AllowedFilter::exact('causer_id'),
                AllowedFilter::exact('log_name'),
                AllowedFilter::callback('period', function (Builder $query, mixed $value): void {
                    $days = match ($value) {
                        'today' => 0,
                        '7d' => 7,
                        '30d' => 30,
                        '90d' => 90,
                        default => null,
                    };

                    if ($days !== null) {
                        $since = CarbonImmutable::now(self::DAY_TIMEZONE)->startOfDay()->subDays($days);
                        $query->where('created_at', '>=', $since->utc());
                    }
                }),
            )
            ->allowedSorts('created_at')
            ->defaultSort('-created_at');

        Pagination::orderByIdLikeSort($query, $request, '-created_at');

        return ActivityResource::collection(Pagination::paginate($query, $request));
    }
}
