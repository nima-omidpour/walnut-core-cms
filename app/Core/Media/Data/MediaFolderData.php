<?php

declare(strict_types=1);

namespace App\Core\Media\Data;

use App\Core\Media\Models\MediaFolder;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A media folder; `media_count` counts only the files directly in it. */
#[TypeScript]
final class MediaFolderData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public ?int $parent_id,
        public int $media_count,
    ) {}

    public static function fromModel(MediaFolder $folder): self
    {
        return new self(
            id: (int) $folder->id,
            name: $folder->name,
            parent_id: $folder->parent_id,
            media_count: (int) ($folder->media_count ?? 0),
        );
    }
}
