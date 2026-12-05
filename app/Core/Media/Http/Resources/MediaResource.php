<?php

declare(strict_types=1);

namespace App\Core\Media\Http\Resources;

use App\Core\Api\Http\Resources\ApiResource;
use App\Core\Media\Data\MediaData;
use App\Core\Media\Models\Media;
use App\Models\User;
use Illuminate\Http\Request;

/** A media file; MediaData defines the shape. */
final class MediaResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Media $media */
        $media = $this->resource;
        $viewer = $request->user();

        return MediaData::fromModel($media, $viewer instanceof User ? $viewer : null)->toArray();
    }
}
