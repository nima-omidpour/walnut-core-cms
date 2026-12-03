<?php

declare(strict_types=1);

namespace Tests\Support\Blocks;

use App\Core\Content\Blocks\Media\MediaImage;
use App\Core\Content\Blocks\Media\MediaResolver;

/**
 * A media library for tests: images 1 to 9 exist, each at /media/<id>.jpg with two sizes.
 */
final class FakeMediaResolver implements MediaResolver
{
    public function images(array $ids): array
    {
        $found = [];
        foreach ($ids as $id) {
            if ($id >= 1 && $id <= 9) {
                $found[$id] = new MediaImage(
                    url: "/media/{$id}.jpg",
                    width: 1200,
                    height: 800,
                    srcset: "/media/{$id}-600.webp 600w, /media/{$id}-1200.webp 1200w",
                    alt: "تصویر {$id}",
                );
            }
        }

        return $found;
    }
}
