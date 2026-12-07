<?php

declare(strict_types=1);

namespace App\Core\Themes;

use App\Core\Themes\Exceptions\InvalidThemeException;
use Composer\Semver\VersionParser;
use JsonException;
use UnexpectedValueException;

/**
 * The parsed and validated contents of a theme's theme.json (docs/06, ADR 0005).
 *
 *     {
 *         "name": "Walnut Default",            // display name
 *         "version": "1.0.0",                  // semantic version
 *         "description": "...",                // optional
 *         "parent": "default",                 // optional: makes this a child theme of that folder
 *         "requires": { "core": "^0.1" },      // optional: core version constraint
 *         "menu_locations": { "primary": "منوی اصلی" },  // optional: key => label
 *         "settings": {},                      // optional: editable in the admin (ThemeSetting)
 *         "supports": { "blocks": ["heading"] }  // optional
 *     }
 *
 * The folder name is the theme's id (slug).
 */
final readonly class ThemeManifest
{
    public const FILE = 'theme.json';

    private const SLUG_PATTERN = '/^[a-z0-9][a-z0-9-]{0,49}$/';

    private const SEMVER_PATTERN = '/^(0|[1-9]\d*)\.(0|[1-9]\d*)\.(0|[1-9]\d*)(-[0-9A-Za-z.-]+)?(\+[0-9A-Za-z.-]+)?$/';

    private const LOCATION_PATTERN = '/^[a-z][a-z0-9_]{0,49}$/';

    private const BLOCK_PATTERN = '/^[a-z][a-z0-9_.-]{0,99}$/';

    /**
     * @param  array<string, string>  $menuLocations  key => label
     * @param  array<string, ThemeSetting>  $settings  the settings the theme declares
     * @param  list<string>  $blocks
     */
    public function __construct(
        public string $slug,
        public string $name,
        public string $version,
        public ?string $description,
        public ?string $parent,
        public ?string $coreConstraint,
        public array $menuLocations,
        public array $settings,
        public array $blocks,
        public string $path,
    ) {}

    public static function isValidSlug(string $slug): bool
    {
        return preg_match(self::SLUG_PATTERN, $slug) === 1;
    }

    public function viewsPath(): string
    {
        return $this->path.DIRECTORY_SEPARATOR.'views';
    }

    public function assetsPath(): string
    {
        return $this->path.DIRECTORY_SEPARATOR.'assets';
    }

    /**
     * @throws InvalidThemeException
     */
    public static function fromFile(string $file): self
    {
        $directory = dirname($file);
        $slug = basename($directory);

        if (! is_file($file) || ! is_readable($file)) {
            throw new InvalidThemeException($slug, $directory, ['theme.json is missing or unreadable']);
        }

        try {
            $data = json_decode((string) file_get_contents($file), true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new InvalidThemeException($slug, $directory, ['not valid JSON ('.$e->getMessage().')']);
        }

        if (! is_array($data) || array_is_list($data)) {
            throw new InvalidThemeException($slug, $directory, ['must contain a JSON object']);
        }

        return self::fromArray($data, $directory);
    }

    /**
     * @param  array<mixed>  $data  decoded theme.json
     * @param  string  $path  the theme's folder; its name is the slug
     *
     * @throws InvalidThemeException
     */
    public static function fromArray(array $data, string $path): self
    {
        $errors = [];
        $slug = basename($path);

        if (! self::isValidSlug($slug)) {
            $errors[] = sprintf('folder name "%s" must be lower-case letters, digits and dashes (max 50)', $slug);
        }

        $name = $data['name'] ?? null;
        if (! is_string($name) || trim($name) === '') {
            $errors[] = 'missing required field "name"';
            $name = $slug;
        } elseif (mb_strlen($name) > 100) {
            $errors[] = '"name" is longer than 100 characters';
        }

        $version = $data['version'] ?? null;
        if (! is_string($version) || $version === '') {
            $errors[] = 'missing required field "version"';
            $version = '';
        } elseif (preg_match(self::SEMVER_PATTERN, $version) !== 1) {
            $errors[] = sprintf('version "%s" is not a semantic version such as 1.0.0', $version);
        }

        $description = $data['description'] ?? null;
        if ($description !== null && (! is_string($description) || mb_strlen($description) > 500)) {
            $errors[] = '"description" must be text of at most 500 characters';
            $description = null;
        }

        $parent = $data['parent'] ?? null;
        if ($parent !== null) {
            if (! is_string($parent) || ! self::isValidSlug($parent)) {
                $errors[] = '"parent" must be the folder name of another theme';
                $parent = null;
            } elseif ($parent === $slug) {
                $errors[] = 'a theme cannot be its own parent';
                $parent = null;
            }
        }

        $coreConstraint = null;
        if (array_key_exists('requires', $data)) {
            $requires = $data['requires'];
            if (! is_array($requires) || ! isset($requires['core']) || ! is_string($requires['core'])
                || ! self::isValidConstraint($requires['core'])) {
                $errors[] = '"requires.core" must be a valid version constraint such as ^0.1';
            } else {
                $coreConstraint = $requires['core'];
            }
        }

        $menuLocations = [];
        $rawLocations = $data['menu_locations'] ?? [];
        if (! is_array($rawLocations) || ($rawLocations !== [] && array_is_list($rawLocations))) {
            $errors[] = '"menu_locations" must be an object of location key => label';
        } else {
            foreach ($rawLocations as $key => $label) {
                $key = (string) $key;
                if (preg_match(self::LOCATION_PATTERN, $key) !== 1) {
                    $errors[] = sprintf('menu location "%s" must be lower-case letters, digits and underscores', $key);
                } elseif (! is_string($label) || trim($label) === '' || mb_strlen($label) > 100) {
                    $errors[] = sprintf('menu location "%s" needs a label of at most 100 characters', $key);
                } else {
                    $menuLocations[$key] = $label;
                }
            }
        }

        $settings = [];
        $rawSettings = $data['settings'] ?? [];
        if (! is_array($rawSettings) || ($rawSettings !== [] && array_is_list($rawSettings))) {
            $errors[] = '"settings" must be an object';
        } elseif (count($rawSettings) > ThemeSetting::MAX_SETTINGS) {
            $errors[] = sprintf('"settings" declares more than %d settings', ThemeSetting::MAX_SETTINGS);
        } else {
            foreach ($rawSettings as $key => $definition) {
                $setting = ThemeSetting::parse((string) $key, $definition, $errors);
                if ($setting !== null) {
                    $settings[$setting->key] = $setting;
                }
            }
        }

        $blocks = [];
        $supports = $data['supports'] ?? [];
        if (! is_array($supports) || ($supports !== [] && array_is_list($supports))) {
            $errors[] = '"supports" must be an object';
        } else {
            $rawBlocks = $supports['blocks'] ?? [];
            if (! is_array($rawBlocks) || ! array_is_list($rawBlocks)) {
                $errors[] = '"supports.blocks" must be a list of block names';
            } else {
                foreach ($rawBlocks as $block) {
                    if (! is_string($block) || preg_match(self::BLOCK_PATTERN, $block) !== 1) {
                        $errors[] = '"supports.blocks" contains an invalid block name';
                    } else {
                        $blocks[] = $block;
                    }
                }
            }
        }

        if ($errors !== []) {
            throw new InvalidThemeException($slug, $path, $errors);
        }

        return new self(
            slug: $slug,
            name: $name,
            version: $version,
            description: $description,
            parent: $parent,
            coreConstraint: $coreConstraint,
            menuLocations: $menuLocations,
            settings: $settings,
            blocks: array_values(array_unique($blocks)),
            path: $path,
        );
    }

    private static function isValidConstraint(string $constraint): bool
    {
        try {
            (new VersionParser)->parseConstraints($constraint);

            return true;
        } catch (UnexpectedValueException) {
            return false;
        }
    }
}
