<?php

declare(strict_types=1);

namespace App\Core\Content\Blocks\Types;

use App\Core\Content\Blocks\BlockErrors;
use App\Core\Content\Blocks\BlockType;
use App\Core\Content\Blocks\BlockView;
use App\Core\Content\Blocks\Field;
use App\Core\Content\Blocks\VideoProviders;

/**
 * A video from an allowed provider (docs/07). The editor turns a pasted address into the
 * provider and the video id; the renderer (task 1.7) builds the iframe itself.
 *
 * attrs: { provider, video_id, title (for the iframe, screen readers), caption }
 */
final class VideoBlock extends BlockType
{
    public function name(): string
    {
        return 'video';
    }

    public function label(): string
    {
        return __('Video');
    }

    public function category(): string
    {
        return 'media';
    }

    protected function defineFields(): array
    {
        return [
            Field::enum('provider', VideoProviders::enabled())->label(__('Provider')),
            Field::string('video_id')->max(64)->pattern('[A-Za-z0-9_-]+')->label(__('Video')),
            Field::string('title')->max(200)->label(__('Title')),
            Field::string('caption')->max(300)->label(__('Caption')),
        ];
    }

    public function validate(array $attrs, array $children, string $path, BlockErrors $errors): void
    {
        $provider = $attrs['provider'] ?? null;
        $id = $attrs['video_id'] ?? null;

        if (is_string($provider) && is_string($id) && $id !== '' && ! VideoProviders::isValidId($provider, $id)) {
            $errors->add($path.'.attrs.video_id', __('This is not a valid video for the chosen provider.'));
        }
    }

    public function isEmpty(BlockView $block): bool
    {
        return $this->embedUrl($block) === null;
    }

    public function viewData(BlockView $block): array
    {
        return [
            'embedUrl' => $this->embedUrl($block),
            // An iframe needs a name for screen readers.
            'title' => $block->string('title') !== '' ? $block->string('title') : __('Video'),
        ];
    }

    /** Null when the video id is not valid or its provider is no longer allowed on this site. */
    private function embedUrl(BlockView $block): ?string
    {
        $provider = $block->string('provider');
        if (! in_array($provider, VideoProviders::enabled(), true)) {
            return null;
        }

        return VideoProviders::embedUrl($provider, $block->string('video_id'));
    }
}
