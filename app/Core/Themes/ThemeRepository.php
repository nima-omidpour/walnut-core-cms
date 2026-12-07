<?php

declare(strict_types=1);

namespace App\Core\Themes;

use App\Core\Themes\Exceptions\InvalidThemeException;

/**
 * Finds themes in the themes folder (config walnut.themes.path, `themes/` by default) and in the
 * site's extensions (`extensions/themes/`, ADR 0018). A core theme wins over an extension with
 * the same folder name.
 */
final class ThemeRepository
{
    public function path(): string
    {
        return rtrim((string) config('walnut.themes.path'), '/\\');
    }

    /** Where a site's own themes live. */
    public function extensionsPath(): string
    {
        $path = (string) config('walnut.extensions.path');

        return rtrim($path !== '' ? $path : base_path('extensions'), '/\\').DIRECTORY_SEPARATOR.'themes';
    }

    /**
     * Every theme folder, by name: the theme, or why it cannot be read.
     *
     * @return array<string, ThemeManifest|InvalidThemeException>
     */
    public function all(): array
    {
        $themes = [];

        foreach ([$this->path(), $this->extensionsPath()] as $root) {
            foreach (glob($root.DIRECTORY_SEPARATOR.'*', GLOB_ONLYDIR) ?: [] as $directory) {
                $slug = basename($directory);
                try {
                    $themes[$slug] ??= $this->find($slug);
                } catch (InvalidThemeException $e) {
                    $themes[$slug] = $e;
                }
            }
        }

        ksort($themes);

        return $themes;
    }

    /**
     * @throws InvalidThemeException when the theme does not exist or its theme.json is invalid
     */
    public function find(string $slug): ThemeManifest
    {
        if (! ThemeManifest::isValidSlug($slug)) {
            throw new InvalidThemeException($slug, $this->path(), ['not a valid theme folder name']);
        }

        $directory = $this->path().DIRECTORY_SEPARATOR.$slug;

        if (! is_dir($directory)) {
            $directory = $this->extensionsPath().DIRECTORY_SEPARATOR.$slug;
        }

        if (! is_dir($directory)) {
            throw new InvalidThemeException($slug, $directory, ['theme folder not found']);
        }

        return ThemeManifest::fromFile($directory.DIRECTORY_SEPARATOR.ThemeManifest::FILE);
    }
}
