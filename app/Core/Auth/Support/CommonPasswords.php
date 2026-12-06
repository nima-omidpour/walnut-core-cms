<?php

declare(strict_types=1);

namespace App\Core\Auth\Support;

/**
 * The bundled list of common passwords (resources/security/common-passwords.txt).
 * Checked offline; never use an online lookup (docs/07, hard rule 3).
 */
final class CommonPasswords
{
    /** @var array<string, true>|null */
    private static ?array $list = null;

    public static function contains(#[\SensitiveParameter] string $password): bool
    {
        return isset(self::load()[mb_strtolower(trim($password))]);
    }

    /**
     * @return array<string, true>
     */
    private static function load(): array
    {
        if (self::$list !== null) {
            return self::$list;
        }

        $file = resource_path('security/common-passwords.txt');
        $lines = is_readable($file) ? file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : false;

        self::$list = [];
        foreach ($lines === false ? [] : $lines as $line) {
            self::$list[mb_strtolower(trim($line))] = true;
        }

        return self::$list;
    }
}
