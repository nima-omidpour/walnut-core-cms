<?php

declare(strict_types=1);

namespace App\Core\Settings\Groups;

use App\Core\Settings\SettingDefinition;
use App\Core\Settings\SettingsGroup;
use Closure;

/**
 * HTTPS for the whole site (docs/07 "HTTP headers and transport", task 2.5), read by the
 * SecurityHeaders middleware:
 *
 * - `force_https` redirects every plain-HTTP request to HTTPS;
 * - `hsts` sends `Strict-Transport-Security: max-age=31536000` on HTTPS responses, so browsers
 *   refuse plain HTTP to the site for a year.
 *
 * Both can be switched on only from a page that was itself opened over HTTPS: that proves the
 * certificate works and that the app sees HTTPS through any proxy (TRUSTED_PROXIES), since
 * either setting on an HTTP-only site would lock visitors out or loop. Switching off always works.
 */
final class SecuritySettings extends SettingsGroup
{
    public static function name(): string
    {
        return 'security';
    }

    public static function definitions(): array
    {
        return [
            'force_https' => SettingDefinition::boolean(false, [self::onlyOverHttps()]),
            'hsts' => SettingDefinition::boolean(false, [self::onlyOverHttps()]),
        ];
    }

    private static function onlyOverHttps(): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail): void {
            if (filter_var($value, FILTER_VALIDATE_BOOLEAN) && ! request()->isSecure()) {
                $fail(__('Open the admin over https:// first: this can only be turned on from a secure connection.'));
            }
        };
    }
}
