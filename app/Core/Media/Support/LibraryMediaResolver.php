<?php

declare(strict_types=1);

namespace App\Core\Media\Support;

use App\Core\Content\Blocks\Media\MediaImage;
use App\Core\Content\Blocks\Media\MediaResolver;
use App\Core\Media\Models\Media;
use App\Core\Media\Models\MediaLibrary;

/**
 * Finds images for image and gallery blocks (one query for all ids). The default source is the
 * large WebP copy once it exists, otherwise the re-encoded original; the srcset lists the WebP
 * copies made so far, so a page works before the queue has run and improves after.
 *
 * Bound per request or queued job (scoped) and remembers what it looked up, found or not, so
 * blocks that each ask for their own image after RenderEntryContent asked for all of them cost
 * no further queries (task 2.4).
 */
final class LibraryMediaResolver implements MediaResolver
{
    /** @var array<int, MediaImage|null> */
    private array $resolved = [];

    public function images(array $ids): array
    {
        $ids = array_values(array_unique($ids));
        $missing = array_values(array_filter($ids, fn (int $id): bool => ! array_key_exists($id, $this->resolved)));

        if ($missing !== []) {
            foreach ($missing as $id) {
                $this->resolved[$id] = null;
            }

            $found = Media::query()
                ->where('collection_name', MediaLibrary::COLLECTION)
                ->whereIn('id', $missing)
                ->where('mime_type', 'like', 'image/%')
                ->get();

            foreach ($found as $media) {
                $this->resolved[(int) $media->id] = $this->image($media);
            }
        }

        $images = [];
        foreach ($ids as $id) {
            if ($this->resolved[$id] !== null) {
                $images[$id] = $this->resolved[$id];
            }
        }

        return $images;
    }

    private function image(Media $media): MediaImage
    {
        $sources = [];
        foreach ([Media::MEDIUM, Media::LARGE] as $conversion) {
            $url = $media->conversionUrl($conversion);
            $size = $media->conversionSize($conversion);
            if ($url !== null && $size !== null) {
                $sources[$size[0]] = $url.' '.$size[0].'w';
            }
        }

        $large = $media->conversionUrl(Media::LARGE);
        [$width, $height] = $large !== null
            ? ($media->conversionSize(Media::LARGE) ?? [$media->width, $media->height])
            : [$media->width, $media->height];

        return new MediaImage(
            url: $large ?? $media->getUrl(),
            width: $width,
            height: $height,
            srcset: $sources === [] ? null : implode(', ', $sources),
            alt: (string) $media->alt,
        );
    }
}
