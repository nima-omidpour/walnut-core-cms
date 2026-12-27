<?php

declare(strict_types=1);

namespace App\Core\Auth\Support;

use App\Core\Content\Blocks\Media\MediaImage;
use App\Core\Content\Blocks\Media\MediaResolver;
use App\Core\Settings\Groups\GeneralSettings;
use App\Core\Settings\Groups\LoginSettings;
use App\Core\Settings\SettingsManager;
use Illuminate\Database\QueryException;
use PDOException;

/**
 * What the sign-in pages show of the site (LoginSettings). It is printed in the admin shell,
 * since nobody is signed in yet to ask the API; it holds only what a visitor may see.
 */
final class LoginPage
{
    public function __construct(
        private readonly SettingsManager $settings,
        private readonly MediaResolver $media,
    ) {}

    /**
     * @return array{title: string|null, text: string|null, logo: array{url: string, width: int|null, height: int|null}|null, background: array{url: string, srcset: string|null}|null, accent: string|null, sharp: bool, dark: bool}
     */
    public function details(): array
    {
        try {
            $login = $this->settings->all(LoginSettings::name());
            $general = $this->settings->all(GeneralSettings::name());

            $logoId = $login['logo_media_id'] ?? $general['logo_media_id'];
            $backgroundId = $login['background_media_id'];
            $images = $this->media->images(array_values(array_filter([$logoId, $backgroundId], is_int(...))));
        } catch (QueryException|PDOException) {
            // Not installed yet, or the database is down.
            $login = $general = $images = [];
            $logoId = $backgroundId = null;
        }

        $logo = is_int($logoId) ? ($images[$logoId] ?? null) : null;
        $background = is_int($backgroundId) ? ($images[$backgroundId] ?? null) : null;

        return [
            'title' => self::text($login['title'] ?? null),
            'text' => self::text($login['text'] ?? null) ?? self::text($general['tagline'] ?? null),
            'logo' => $logo instanceof MediaImage ? ['url' => $logo->url, 'width' => $logo->width, 'height' => $logo->height] : null,
            'background' => $background instanceof MediaImage ? ['url' => $background->url, 'srcset' => $background->srcset] : null,
            'accent' => self::text($login['accent_color'] ?? null),
            'sharp' => ($login['corners'] ?? null) === LoginSettings::SHARP,
            'dark' => ($login['always_dark'] ?? false) === true,
        ];
    }

    private static function text(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
