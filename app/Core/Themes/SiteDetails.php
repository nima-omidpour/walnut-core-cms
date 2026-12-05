<?php

declare(strict_types=1);

namespace App\Core\Themes;

use App\Core\Content\Blocks\Media\MediaImage;
use App\Core\Content\Blocks\Media\MediaResolver;
use App\Core\Settings\Groups\GeneralSettings;
use App\Core\Settings\Groups\ScriptsSettings;
use App\Core\Settings\SettingsManager;
use Illuminate\Database\QueryException;
use PDOException;

/**
 * The site's details for theme templates (`$site`): name, tagline, logo and favicon (one query
 * for both images), and the header and footer code from the scripts settings. Before the
 * database is ready (fresh install, broken connection) the public site still renders, with the
 * app name and nothing else.
 */
final class SiteDetails
{
    /** @var array{name: string, tagline: string|null, logo: MediaImage|null, favicon: string|null, header_script: string|null, footer_script: string|null}|null */
    private ?array $details = null;

    public function __construct(
        private readonly SettingsManager $settings,
        private readonly MediaResolver $media,
    ) {}

    /**
     * @return array{name: string, tagline: string|null, logo: MediaImage|null, favicon: string|null, header_script: string|null, footer_script: string|null}
     */
    public function get(): array
    {
        if ($this->details !== null) {
            return $this->details;
        }

        $name = null;
        $tagline = null;
        $logo = null;
        $favicon = null;
        $header = null;
        $footer = null;

        try {
            $name = $this->settings->get(GeneralSettings::name(), 'site_name');
            $tagline = $this->settings->get(GeneralSettings::name(), 'tagline');

            $logoId = $this->settings->get(GeneralSettings::name(), 'logo_media_id');
            $faviconId = $this->settings->get(GeneralSettings::name(), 'favicon_media_id');
            $ids = array_values(array_filter([$logoId, $faviconId], 'is_int'));
            $images = $this->media->images($ids);
            $logo = is_int($logoId) ? ($images[$logoId] ?? null) : null;
            $favicon = is_int($faviconId) ? ($images[$faviconId]->url ?? null) : null;

            $header = $this->settings->get(ScriptsSettings::name(), 'header_script');
            $footer = $this->settings->get(ScriptsSettings::name(), 'footer_script');
        } catch (QueryException|PDOException) {
            // Not installed yet, or the database is down: render with what we have.
        }

        return $this->details = [
            'name' => is_string($name) && $name !== '' ? $name : (string) config('app.name'),
            'tagline' => is_string($tagline) && $tagline !== '' ? $tagline : null,
            'logo' => $logo,
            'favicon' => $favicon,
            'header_script' => is_string($header) && trim($header) !== '' ? $header : null,
            'footer_script' => is_string($footer) && trim($footer) !== '' ? $footer : null,
        ];
    }
}
