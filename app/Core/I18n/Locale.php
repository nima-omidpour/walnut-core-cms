<?php

declare(strict_types=1);

namespace App\Core\I18n;

/**
 * Languages the CMS supports. Content carries a locale column, but v1 has no multilingual
 * content (one site language); the column keeps the door open without a migration later.
 */
enum Locale: string
{
    case Fa = 'fa';
    case En = 'en';

    public static function default(): self
    {
        return self::Fa;
    }

    /** Right-to-left languages. */
    public function isRtl(): bool
    {
        return $this === self::Fa;
    }
}
