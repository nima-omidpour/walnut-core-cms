<?php

declare(strict_types=1);

namespace App\Core\Media\Actions;

use App\Core\Media\Models\Media;

/**
 * Deletes a file and its conversions from disk (the library's observer removes the files).
 * Blocks that pointed to it render nothing once their cached HTML expires (MediaResolver).
 */
final class DeleteMedia
{
    public function handle(Media $media): void
    {
        $media->delete();
    }
}
