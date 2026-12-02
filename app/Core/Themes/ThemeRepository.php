<?php

declare(strict_types=1);

namespace App\Core\Themes;

use App\Core\Themes\Exceptions\InvalidThemeException;

/**
 * Finds themes in the themes folder (config walnut.themes.path, `themes/` by default).
 */
final class ThemeRepository
{
    public function path(): string
    {
        return rtrim((string) config('walnut.themes.path'), '/\\');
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
            throw new InvalidThemeException($slug, $directory, ['theme folder not found']);
        }

        return ThemeManifest::fromFile($directory.DIRECTORY_SEPARATOR.ThemeManifest::FILE);
    }
}
