<?php

declare(strict_types=1);

namespace App\Core\I18n;

/**
 * Languages the CMS supports for content (ADR 0020). The main language (APP_LOCALE) has no URL
 * prefix; the others are switched on in the language settings and live under `/ar`, `/en`...
 */
enum Locale: string
{
    case Fa = 'fa';
    case Ar = 'ar';
    case En = 'en';

    /** The site's main language. */
    public static function default(): self
    {
        // Not `app.locale`: that one follows the language of the page being shown.
        return self::tryFrom((string) config('walnut.main_locale')) ?? self::Fa;
    }

    /**
     * Every language but the main one, whether switched on or not.
     *
     * @return list<self>
     */
    public static function additional(): array
    {
        return array_values(array_filter(self::cases(), fn (self $locale): bool => ! $locale->isDefault()));
    }

    public function isDefault(): bool
    {
        return $this === self::default();
    }

    /** What public paths in this language start with: nothing for the main language, else `/ar`. */
    public function pathPrefix(): string
    {
        return $this->isDefault() ? '' : '/'.$this->value;
    }

    /** Right-to-left languages. */
    public function isRtl(): bool
    {
        return $this !== self::En;
    }

    /** The language's name in the language itself, for language switchers. */
    public function label(): string
    {
        return match ($this) {
            self::Fa => 'فارسی',
            self::Ar => 'العربية',
            self::En => 'English',
        };
    }
}
