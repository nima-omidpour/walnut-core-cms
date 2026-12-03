<?php

declare(strict_types=1);

namespace App\Core\Content\Blocks\Types;

use App\Core\Content\Blocks\BlockType;
use App\Core\Content\Blocks\BlockView;
use App\Core\Content\Blocks\Field;
use App\Core\Content\Blocks\Media\MediaResolver;
use App\Core\Content\Blocks\RichTextMark;

/**
 * One image from the media library. The block stores the media item's id, never a file URL;
 * the renderer (task 1.7) builds responsive sources from the media library.
 *
 * attrs: { media_id: int|null, alt, caption: rich text, link: url, size: content|wide|full }
 */
final class ImageBlock extends BlockType
{
    public const SIZES = ['content', 'wide', 'full'];

    public function name(): string
    {
        return 'image';
    }

    public function label(): string
    {
        return __('Image');
    }

    public function category(): string
    {
        return 'media';
    }

    protected function defineFields(): array
    {
        return [
            Field::integer('media_id')->min(1)->label(__('Image')),
            Field::string('alt')->max(250)->label(__('Alternative text')),
            Field::richText('caption')
                ->max(500)
                ->marks([RichTextMark::Bold, RichTextMark::Italic, RichTextMark::Link])
                ->label(__('Caption')),
            Field::url('link')->label(__('Link')),
            Field::enum('size', self::SIZES)->label(__('Size')),
        ];
    }

    public function isEmpty(BlockView $block): bool
    {
        return $block->attr('media_id') === null;
    }

    /** The image from the media library (null when it no longer exists: nothing is shown). */
    public function viewData(BlockView $block): array
    {
        $id = $block->integer('media_id');
        $image = app(MediaResolver::class)->images([$id])[$id] ?? null;

        return [
            'image' => $image,
            'alt' => $block->string('alt') !== '' ? $block->string('alt') : ($image->alt ?? ''),
        ];
    }
}
