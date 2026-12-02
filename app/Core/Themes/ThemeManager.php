<?php

declare(strict_types=1);

namespace App\Core\Themes;

use App\Core\Themes\Exceptions\InvalidThemeException;
use Composer\Semver\Semver;
use Illuminate\View\Factory as ViewFactory;
use Psr\Log\LoggerInterface;

/**
 * Picks the theme the public site renders with and registers it as the `theme::` view namespace.
 *
 * View resolution order (docs/06): child theme, theme, core. `view('theme::home')` looks in the
 * child theme's views, then its parent's, then resources/views/theme.
 *
 * A theme that is missing, invalid, incompatible with this core version, or whose parent is
 * unusable never breaks the site: it is logged, the fallback theme is tried, and if that fails
 * too the core views are used on their own.
 */
final class ThemeManager
{
    public const VIEW_NAMESPACE = 'theme';

    /** @var list<ThemeManifest> active theme first, then its parent */
    private array $chain = [];

    /** @var list<string> why a configured theme was not used */
    private array $problems = [];

    public function __construct(
        private readonly ThemeRepository $themes,
        private readonly ViewFactory $views,
        private readonly MenuLocationRegistry $menuLocations,
        private readonly LoggerInterface $log,
    ) {}

    /** Resolves the active theme and registers its views and menu locations. Safe to call again. */
    public function boot(): void
    {
        $this->problems = [];
        $this->chain = $this->resolve();

        $this->views->replaceNamespace(self::VIEW_NAMESPACE, $this->viewPaths());
        // The finder remembers where it found each view; forget that when the paths change.
        $this->views->flushFinderCache();
        $this->menuLocations->replace($this->collectMenuLocations());
    }

    /** The theme in use (a child theme when one is active), or null when only core views are used. */
    public function active(): ?ThemeManifest
    {
        return $this->chain[0] ?? null;
    }

    /**
     * @return list<ThemeManifest> active theme first, then its parent
     */
    public function chain(): array
    {
        return $this->chain;
    }

    /**
     * @return list<string> problems that made the loader fall back, for the health screen
     */
    public function problems(): array
    {
        return $this->problems;
    }

    /**
     * @return list<string> view folders in resolution order
     */
    public function viewPaths(): array
    {
        $paths = [];
        foreach ($this->chain as $theme) {
            if (is_dir($theme->viewsPath())) {
                $paths[] = $theme->viewsPath();
            }
        }
        $paths[] = (string) config('walnut.themes.core_views');

        return $paths;
    }

    /**
     * The public URL of a theme asset such as `css/theme.css`, taken from the first theme in the
     * chain that has it, with the theme version for cache busting. Null when no theme has it or
     * the path is not a plain relative file path.
     */
    public function assetUrl(string $path): ?string
    {
        if (! self::isSafeAssetPath($path)) {
            return null;
        }

        foreach ($this->chain as $theme) {
            if (is_file($theme->assetsPath().DIRECTORY_SEPARATOR.$path)) {
                return asset('themes/'.$theme->slug.'/'.$path).'?v='.rawurlencode($theme->version);
            }
        }

        return null;
    }

    public static function isSafeAssetPath(string $path): bool
    {
        return ! str_contains($path, '..')
            && preg_match('#^[A-Za-z0-9_-]+(/[A-Za-z0-9_.-]+)*\.[A-Za-z0-9]+$#', $path) === 1;
    }

    /**
     * @return list<ThemeManifest>
     */
    private function resolve(): array
    {
        $active = (string) config('walnut.themes.active', 'default');
        $fallback = (string) config('walnut.themes.fallback', 'default');

        try {
            return $this->chainFor($active);
        } catch (InvalidThemeException $e) {
            $this->report($e);
        }

        if ($fallback !== $active) {
            try {
                return $this->chainFor($fallback);
            } catch (InvalidThemeException $e) {
                $this->report($e);
            }
        }

        $this->log->error('No usable theme; the public site is using the core views only.');

        return [];
    }

    /**
     * @return list<ThemeManifest>
     *
     * @throws InvalidThemeException
     */
    private function chainFor(string $slug): array
    {
        $theme = $this->themes->find($slug);
        $this->assertCompatible($theme);

        if ($theme->parent === null) {
            return [$theme];
        }

        try {
            $parent = $this->themes->find($theme->parent);
            $this->assertCompatible($parent);
        } catch (InvalidThemeException $e) {
            throw new InvalidThemeException($theme->slug, $theme->path, [
                sprintf('its parent theme "%s" is not usable (%s)', $theme->parent, implode('; ', $e->errors)),
            ]);
        }

        // One level only, as in WordPress: a parent cannot itself be a child theme.
        if ($parent->parent !== null) {
            throw new InvalidThemeException($theme->slug, $theme->path, [
                sprintf('its parent "%s" is itself a child theme', $parent->slug),
            ]);
        }

        return [$theme, $parent];
    }

    /**
     * @throws InvalidThemeException
     */
    private function assertCompatible(ThemeManifest $theme): void
    {
        $core = (string) config('walnut.version');

        if ($theme->coreConstraint !== null && ! Semver::satisfies($core, $theme->coreConstraint)) {
            throw new InvalidThemeException($theme->slug, $theme->path, [
                sprintf('it requires core %s, this site runs %s', $theme->coreConstraint, $core),
            ]);
        }
    }

    /**
     * A child theme inherits its parent's locations and may add or relabel them.
     *
     * @return array<string, string>
     */
    private function collectMenuLocations(): array
    {
        $locations = [];
        foreach (array_reverse($this->chain) as $theme) {
            $locations = [...$locations, ...$theme->menuLocations];
        }

        return $locations;
    }

    private function report(InvalidThemeException $e): void
    {
        $this->problems[] = $e->getMessage();
        $this->log->warning('Theme not usable; falling back.', ['theme' => $e->theme, 'errors' => $e->errors]);
    }
}
