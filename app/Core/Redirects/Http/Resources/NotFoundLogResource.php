<?php

declare(strict_types=1);

namespace App\Core\Redirects\Http\Resources;

use App\Core\Api\Http\Resources\ApiResource;
use App\Core\Redirects\Data\NotFoundLogData;
use App\Core\Redirects\Models\NotFoundLog;
use Illuminate\Http\Request;

/** Wraps NotFoundLogData in the API envelope. */
final class NotFoundLogResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var NotFoundLog $row */
        $row = $this->resource;

        return NotFoundLogData::fromModel($row)->toArray();
    }
}
