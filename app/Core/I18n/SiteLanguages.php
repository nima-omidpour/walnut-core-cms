<?php

declare(strict_types=1);

namespace App\Core\I18n;

use App\Core\Settings\Groups\LanguageSettings;
use App\Core\Settings\SettingsManager;
use Illuminate\Database\QueryException;
use PDOException;

/**
 * The languages the public site is switched to (ADR 0020), and the site texts an editor wrote in
 * them. With no additional language on, the site behaves exactly as a one-language site.
 */
final class SiteLanguages
{
    public function __construct(private readonly SettingsManager $settings) {}

    /**
     * The main language first, then the additional ones that are switched on.
     *
     * @return list<Locale>
     */
    public function enabled(): array
    {
        try {
            $on = array_filter(
                Locale::additional(),
                fn (Locale $locale): bool => $this->settings->get(LanguageSettings::name(), $locale->value.'_enabled') === true,
            );
        } catch (QueryException|PDOException) {
            // Not installed yet, or the database is down.
            $on = [];
        }

        return [Locale::default(), ...array_values($on)];
    }

    public function isEnabled(Locale $locale): bool
    {
        return in_array($locale, $this->enabled(), true);
    }

    public function isMultilingual(): bool
    {
        return count($this->enabled()) > 1;
    }

    /** The language of the page being shown. */
    public static function current(): Locale
    {
        return Locale::tryFrom(app()->getLocale()) ?? Locale::default();
    }

    /**
     * A site text (`site_name`, `tagline`, `contact_address`, `home_description`) in the language
     * of the page, or null in the main language and where no translation was written.
     */
    public function text(string $key): ?string
    {
        $locale = self::current();
        if ($locale->isDefault()) {
            return null;
        }
        $value = $this->settings->get(LanguageSettings::name(), $locale->value.'_'.$key);

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
