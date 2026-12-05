<?php

declare(strict_types=1);

namespace App\Core\Media\Data;

use App\Core\Media\Enums\MediaKind;
use App\Core\Media\Models\Media;
use App\Core\Media\Policies\MediaPolicy;
use App\Models\User;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A file in the media library. `name`, `original_name`, `alt` and `caption` are user text:
 * escape them wherever they are shown. Conversion URLs are null until the queued job has made
 * them (and always for files that are not images).
 */
#[TypeScript]
final class MediaData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public string $original_name,
        public string $extension,
        public ?string $mime_type,
        public MediaKind $kind,
        public int $size,
        public ?int $width,
        public ?int $height,
        public ?string $alt,
        public ?string $caption,
        public ?int $folder_id,
        public string $url,
        public ?string $thumb_url,
        public ?string $medium_url,
        public ?string $large_url,
        public ?MediaUploaderData $uploader,
        public ?string $created_at,
        public MediaAbilitiesData $abilities,
    ) {}

    /** Uses the `uploader` relation: eager-load it for lists. */
    public static function fromModel(Media $media, ?User $viewer = null): self
    {
        $uploader = $media->uploader;
        $policy = new MediaPolicy;

        return new self(
            id: (int) $media->id,
            name: $media->name,
            original_name: $media->original_name,
            extension: strtolower(pathinfo($media->file_name, PATHINFO_EXTENSION)),
            mime_type: $media->mime_type,
            kind: $media->kind(),
            size: (int) $media->size,
            width: $media->width,
            height: $media->height,
            alt: $media->alt,
            caption: $media->caption,
            folder_id: $media->folder_id,
            url: $media->getUrl(),
            thumb_url: $media->conversionUrl(Media::THUMB),
            medium_url: $media->conversionUrl(Media::MEDIUM),
            large_url: $media->conversionUrl(Media::LARGE),
            uploader: $uploader === null ? null : new MediaUploaderData(id: (int) $uploader->id, name: $uploader->name),
            created_at: $media->created_at?->toIso8601String(),
            abilities: new MediaAbilitiesData(
                update: $viewer !== null && $policy->update($viewer, $media),
                delete: $viewer !== null && $policy->delete($viewer, $media),
            ),
        );
    }
}
