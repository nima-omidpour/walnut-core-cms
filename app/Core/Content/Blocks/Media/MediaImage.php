<?php

declare(strict_types=1);

namespace App\Core\Content\Blocks\Media;

/**
 * An image from the media library, ready for an `<img>` tag.
 */
final readonly class MediaImage
{
    /**
     * @param  string  $url  the default source (https or a path on this site)
     * @param  string|null  $srcset  responsive sources, such as "a-480.webp 480w, a-960.webp 960w"
     * @param  string  $alt  the library's alternative text, used when the block has none
     */
    public function __construct(
        public string $url,
        public ?int $width = null,
        public ?int $height = null,
        public ?string $srcset = null,
        public string $alt = '',
    ) {}
}
