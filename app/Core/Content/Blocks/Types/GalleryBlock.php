<?php

declare(strict_types=1);

namespace App\Core\Content\Blocks\Types;

use App\Core\Content\Blocks\BlockType;
use App\Core\Content\Blocks\BlockView;
use App\Core\Content\Blocks\Field;
use App\Core\Content\Blocks\Media\MediaResolver;

/**
 * A grid of images from the media library.
 *
 * attrs: { images: [{ media_id, alt, caption }], columns: 2..5 }
 */
final class GalleryBlock extends BlockType
{
    public const COLUMNS = [2, 3, 4, 5];

    public const MAX_IMAGES = 60;

    public function name(): string
    {
        return 'gallery';
    }

    public function label(): string
    {
        return __('Gallery');
    }

    public function category(): string
    {
        return 'media';
    }

    protected function defineFields(): array
    {
        return [
            Field::list('images', [
                Field::integer('media_id')->min(1)->required()->label(__('Image')),
                Field::string('alt')->max(250)->label(__('Alternative text')),
                Field::string('caption')->max(300)->label(__('Caption')),
            ])->max(self::MAX_IMAGES)->label(__('Images')),
            Field::enum('columns', self::COLUMNS)->default(3)->label(__('Columns')),
        ];
    }

    public function isEmpty(BlockView $block): bool
    {
        return $block->items('images') === [];
    }

    /** The images that still exist in the media library, in the block's order. */
    public function viewData(BlockView $block): array
    {
        $items = $block->items('images');
        $ids = array_values(array_filter(array_map(fn (array $item): mixed => $item['media_id'] ?? null, $items), 'is_int'));
        $found = app(MediaResolver::class)->images($ids);

        $images = [];
        foreach ($items as $item) {
            $image = is_int($item['media_id'] ?? null) ? ($found[$item['media_id']] ?? null) : null;
            if ($image === null) {
                continue;
            }
            $alt = is_string($item['alt'] ?? null) && $item['alt'] !== '' ? $item['alt'] : $image->alt;
            $images[] = ['image' => $image, 'alt' => $alt, 'caption' => is_string($item['caption'] ?? null) ? $item['caption'] : ''];
        }

        return ['images' => $images];
    }
}
