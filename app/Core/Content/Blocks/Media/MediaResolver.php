<?php

declare(strict_types=1);

namespace App\Core\Content\Blocks\Media;

/**
 * How image and gallery blocks find the media items they point to. Blocks store only the media
 * id; the media library (task 1.11) binds its own resolver, which builds the responsive sources.
 * Until then {@see NullMediaResolver} finds nothing, so those blocks render nothing.
 */
interface MediaResolver
{
    /**
     * The images with these ids, by id. Ids that do not exist (or are not images) are left out.
     *
     * @param  list<int>  $ids
     * @return array<int, MediaImage>
     */
    public function images(array $ids): array;
}
