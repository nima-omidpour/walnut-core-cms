<?php

declare(strict_types=1);

namespace App\Core\Modules;

use Composer\Autoload\ClassLoader;

/**
 * Loads the classes of extension modules: `Extensions\Name\Thing` is
 * `<extensions>/modules/Name/Thing.php` (ADR 0018).
 *
 * It is its own loader because a release is built with an authoritative class map and shared
 * hosting has no Composer, so a site's own classes cannot be added to the core's autoloader.
 */
final class ExtensionAutoloader
{
    /** @var array<string, true> folders already registered in this process */
    private static array $registered = [];

    public static function register(string $modulesPath): void
    {
        if (isset(self::$registered[$modulesPath])) {
            return;
        }

        $loader = new ClassLoader;
        $loader->addPsr4('Extensions\\', $modulesPath);
        $loader->register();

        self::$registered[$modulesPath] = true;
    }
}
