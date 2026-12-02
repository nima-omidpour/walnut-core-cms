<?php

declare(strict_types=1);

namespace App\Core\Themes;

use App\Core\Settings\Groups\GeneralSettings;
use App\Core\Settings\SettingsManager;
use Illuminate\Database\QueryException;
use PDOException;

/**
 * The site name and tagline for theme templates (`$site`). Before the database is ready
 * (fresh install, broken connection) the public site still renders, with the app name.
 */
final class SiteDetails
{
    /** @var array{name: string, tagline: string|null}|null */
    private ?array $details = null;

    public function __construct(private readonly SettingsManager $settings) {}

    /**
     * @return array{name: string, tagline: string|null}
     */
    public function get(): array
    {
        if ($this->details !== null) {
            return $this->details;
        }

        try {
            $name = $this->settings->get(GeneralSettings::name(), 'site_name');
            $tagline = $this->settings->get(GeneralSettings::name(), 'tagline');
        } catch (QueryException|PDOException) {
            $name = null;
            $tagline = null;
        }

        return $this->details = [
            'name' => is_string($name) && $name !== '' ? $name : (string) config('app.name'),
            'tagline' => is_string($tagline) && $tagline !== '' ? $tagline : null,
        ];
    }
}
