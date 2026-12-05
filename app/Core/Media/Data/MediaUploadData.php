<?php

declare(strict_types=1);

namespace App\Core\Media\Data;

use App\Core\Media\Models\MediaUpload;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A chunked upload in progress. The client sends chunks of exactly `chunk_size` bytes (the last
 * may be shorter), numbered from 0, starting at chunk `received / chunk_size`.
 */
#[TypeScript]
final class MediaUploadData extends Data
{
    public function __construct(
        public string $id,
        public string $name,
        public int $size,
        public int $received,
        public int $chunk_size,
        public string $expires_at,
    ) {}

    public static function fromModel(MediaUpload $upload): self
    {
        return new self(
            id: $upload->id,
            name: $upload->original_name,
            size: $upload->size,
            received: $upload->received,
            chunk_size: $upload->chunk_size,
            expires_at: $upload->expiresAt()->toIso8601String(),
        );
    }
}
