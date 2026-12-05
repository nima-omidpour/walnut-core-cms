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
 */
final class LibraryMediaResolver implements MediaResolver
{
    public function images(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $found = Media::query()
            ->where('collection_name', MediaLibrary::COLLECTION)
            ->whereIn('id', array_values(array_unique($ids)))
            ->where('mime_type', 'like', 'image/%')
            ->get();

        $images = [];
        foreach ($found as $media) {
            $images[(int) $media->id] = $this->image($media);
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
