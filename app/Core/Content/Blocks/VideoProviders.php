<?php

declare(strict_types=1);

namespace App\Core\Content\Blocks;

/**
 * The video providers the video block knows, and the shape of each one's video id (docs/07:
 * the block stores the provider and the id, never embed code). Which of them a site allows is
 * `walnut.video_providers`.
 */
final class VideoProviders
{
    /** Provider => regular expression for its video ids (without anchors). */
    public const KNOWN = [
        'aparat' => '[A-Za-z0-9]{4,16}',
        'youtube' => '[A-Za-z0-9_-]{11}',
        'vimeo' => '[0-9]{5,12}',
    ];

    /**
     * The allowed providers, in the configured order; Aparat when the setting names none we know.
     *
     * @return non-empty-list<string>
     */
    public static function enabled(): array
    {
        $configured = config('walnut.video_providers', []);
        $enabled = array_values(array_filter(
            is_array($configured) ? $configured : [],
            fn (mixed $name): bool => is_string($name) && isset(self::KNOWN[$name]),
        ));

        return $enabled === [] ? ['aparat'] : array_values(array_unique($enabled));
    }

    /**
     * The player address the iframe loads, built here from the provider and the checked id
     * (never from stored embed code). YouTube uses its no-cookie domain.
     */
    public static function embedUrl(string $provider, string $id): ?string
    {
        if (! self::isValidId($provider, $id)) {
            return null;
        }

        return match ($provider) {
            'aparat' => 'https://www.aparat.com/video/video/embed/videohash/'.$id.'/vt/frame',
            'youtube' => 'https://www.youtube-nocookie.com/embed/'.$id,
            'vimeo' => 'https://player.vimeo.com/video/'.$id,
            default => null,
        };
    }

    public static function isValidId(string $provider, string $id): bool
    {
        $pattern = self::KNOWN[$provider] ?? null;

        return $pattern !== null && preg_match('/^(?:'.$pattern.')$/', $id) === 1;
    }
}
