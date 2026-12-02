<?php

declare(strict_types=1);

namespace App\Core\Content\Http\Resources;

use App\Core\Api\Http\Resources\ApiResource;
use App\Core\Content\Data\EntrySummaryData;
use App\Core\Content\Models\Entry;
use App\Models\User;
use Illuminate\Http\Request;

/** An entry in a list (no content blocks); EntrySummaryData defines the shape. */
final class EntrySummaryResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Entry $entry */
        $entry = $this->resource;
        $viewer = $request->user();

        return EntrySummaryData::fromModel($entry, $viewer instanceof User ? $viewer : null)->toArray();
    }
}
