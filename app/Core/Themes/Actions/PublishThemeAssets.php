<?php

declare(strict_types=1);

namespace App\Core\Themes\Actions;

use App\Core\Themes\ThemeManifest;
use Illuminate\Filesystem\Filesystem;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Copies a theme's pre-built assets (themes/<slug>/assets) to the public folder
 * (public/themes/<slug>), where the web server serves them without PHP. Shared hosting has no
 * build step, so this runs at install, update and theme switch.
 *
 * Only static file types are copied; symlinks and anything else (such as .php) are skipped, so a
 * theme cannot place an executable file in the public folder this way.
 */
final class PublishThemeAssets
{
    public const EXTENSIONS = [
        'css', 'js', 'map', 'woff2', 'woff', 'ttf', 'otf',
        'svg', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'avif', 'ico', 'txt',
    ];

    public function __construct(private readonly Filesystem $files) {}

    /**
     * @return array{copied: list<string>, skipped: list<string>} paths relative to the assets folder
     */
    public function handle(ThemeManifest $theme): array
    {
        $source = $theme->assetsPath();
        $target = rtrim((string) config('walnut.themes.public_path'), '/\\').DIRECTORY_SEPARATOR.$theme->slug;

        // A fresh copy, so files removed from the theme disappear from the public folder too.
        $this->files->deleteDirectory($target);

        $copied = [];
        $skipped = [];

        if (! is_dir($source)) {
            return ['copied' => $copied, 'skipped' => $skipped];
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($source, RecursiveDirectoryIterator::SKIP_DOTS),
        );

        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($source) + 1));

            if ($file->isLink() || ! $file->isFile()
                || ! in_array(strtolower($file->getExtension()), self::EXTENSIONS, true)) {
                $skipped[] = $relative;

                continue;
            }

            $destination = $target.DIRECTORY_SEPARATOR.$relative;
            $this->files->ensureDirectoryExists(dirname($destination));
            $this->files->copy($file->getPathname(), $destination);
            $copied[] = $relative;
        }

        sort($copied);
        sort($skipped);

        return ['copied' => $copied, 'skipped' => $skipped];
    }
}
