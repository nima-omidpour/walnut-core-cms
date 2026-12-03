<?php

declare(strict_types=1);

namespace App\Core\Content\Blocks\Media;

/**
 * The resolver before the media library exists (task 1.11): no image is found.
 */
final class NullMediaResolver implements MediaResolver
{
    public function images(array $ids): array
    {
        return [];
    }
}
