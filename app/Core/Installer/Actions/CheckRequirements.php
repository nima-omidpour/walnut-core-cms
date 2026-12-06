<?php

declare(strict_types=1);

namespace App\Core\Installer\Actions;

use App\Core\Installer\Data\Requirement;

/**
 * Checks the server before installing: PHP version, PHP extensions and writable folders.
 */
final class CheckRequirements
{
    public const MIN_PHP = '8.3.0';

    /** Extensions the app or its packages need at runtime (composer.lock, without dev packages). */
    public const EXTENSIONS = [
        'ctype', 'dom', 'exif', 'fileinfo', 'filter', 'hash', 'json', 'libxml', 'mbstring',
        'openssl', 'pcre', 'pdo', 'pdo_mysql', 'session', 'simplexml', 'tokenizer', 'zlib',
    ];

    /**
     * @return list<Requirement>
     */
    public function handle(): array
    {
        $requirements = [
            new Requirement(
                'php',
                __('PHP :version or newer', ['version' => self::MIN_PHP]),
                version_compare(PHP_VERSION, self::MIN_PHP, '>='),
                PHP_VERSION,
            ),
        ];

        foreach (self::EXTENSIONS as $extension) {
            $requirements[] = new Requirement('extensions', $extension, extension_loaded($extension));
        }

        $requirements[] = new Requirement(
            'extensions',
            'gd / imagick',
            extension_loaded('gd') || extension_loaded('imagick'),
            __('For resizing images'),
        );

        foreach ($this->folders() as $folder) {
            $requirements[] = new Requirement(
                'folders',
                $folder,
                $this->writable(base_path($folder)),
                __('Must be writable'),
            );
        }

        $env = base_path('.env');
        $requirements[] = new Requirement(
            'folders',
            '.env',
            is_file($env) ? is_writable($env) : is_writable(base_path()),
            __('The app folder must be writable so the installer can create .env'),
        );

        $requirements[] = new Requirement(
            'folders',
            '.env.example',
            is_file(base_path('.env.example')),
            __('Template for the settings file; it comes with the release'),
        );

        return $requirements;
    }

    /**
     * @param  list<Requirement>  $requirements
     */
    public static function allPassed(array $requirements): bool
    {
        foreach ($requirements as $requirement) {
            if (! $requirement->passed) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return list<string> relative to the app folder
     */
    private function folders(): array
    {
        return [
            'storage/app',
            'storage/framework/cache',
            'storage/framework/sessions',
            'storage/framework/views',
            'storage/logs',
            'bootstrap/cache',
            'public/media',
            'public/themes',
        ];
    }

    private function writable(string $path): bool
    {
        // Folders that are not in the release zip (public/themes) are created here.
        if (! is_dir($path)) {
            @mkdir($path, 0755, true);
        }

        return is_dir($path) && is_writable($path);
    }
}
