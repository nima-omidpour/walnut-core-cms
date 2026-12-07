<?php

declare(strict_types=1);

namespace App\Core\Themes;

use App\Core\Installer\Installation;
use App\Core\Settings\Groups\AppearanceSettings;
use App\Core\Settings\SettingsManager;
use Illuminate\Contracts\Container\Container;
use Illuminate\Database\QueryException;
use PDOException;

/**
 * What the admin chose for the public site (the `appearance` settings group): the theme and
 * each theme's setting values. Reads nothing before the site is installed, and answers "nothing
 * chosen" when the database cannot be read, so theme loading never depends on it.
 */
final class ThemeOptions
{
    public function __construct(
        private readonly Container $container,
        private readonly Installation $installation,
    ) {}

    /** The theme folder chosen in the admin, or null to follow the configuration. */
    public function chosenTheme(): ?string
    {
        $theme = $this->read('theme');

        return is_string($theme) && $theme !== '' ? $theme : null;
    }

    /**
     * The stored values of one theme's settings, not yet checked against its declarations.
     *
     * @return array<string, mixed>
     */
    public function stored(string $theme): array
    {
        $all = $this->read('theme_settings');
        $values = is_array($all) ? ($all[$theme] ?? null) : null;

        return is_array($values) ? $values : [];
    }

    private function read(string $key): mixed
    {
        if (! $this->installation->isInstalled()) {
            return null;
        }

        try {
            // Resolved each time: the manager is scoped to one request or job.
            return $this->container->make(SettingsManager::class)->get(AppearanceSettings::name(), $key);
        } catch (QueryException|PDOException) {
            return null;
        }
    }
}
