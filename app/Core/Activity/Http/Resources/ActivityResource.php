<?php

declare(strict_types=1);

namespace App\Core\Activity\Http\Resources;

use App\Core\Activity\Data\ActivityData;
use App\Core\Api\Http\Resources\ApiResource;
use Illuminate\Http\Request;
use Spatie\Activitylog\Models\Activity;

/** Wraps ActivityData in the API envelope. */
final class ActivityResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Activity $row */
        $row = $this->resource;

        return ActivityData::fromModel($row)->toArray();
    }
}
