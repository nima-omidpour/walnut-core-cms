<?php

declare(strict_types=1);

namespace App\Core\Content\Http\Resources;

use App\Core\Api\Http\Resources\ApiResource;
use App\Core\Content\Data\EntryData;
use App\Core\Content\Models\Entry;
use App\Models\User;
use Illuminate\Http\Request;

/** One entry in the API envelope; EntryData defines the shape and the TypeScript type. */
final class EntryResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Entry $entry */
        $entry = $this->resource;
        $viewer = $request->user();

        return EntryData::fromModel($entry, $viewer instanceof User ? $viewer : null)->toArray();
    }
}
