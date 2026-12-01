<?php

declare(strict_types=1);

namespace App\Core\Modules;

use App\Core\Modules\Exceptions\InvalidManifestException;
use Composer\Semver\VersionParser;
use Illuminate\Support\Str;
use JsonException;
use UnexpectedValueException;

/**
 * The parsed and validated contents of a module's module.json.
 *
 * Format (see docs/adr/0001-module-kernel.md):
 *
 *     {
 *         "name": "Blog",                                   // StudlyCase, must match the folder name
 *         "version": "1.2.0",                               // semantic version
 *         "requires": { "core": "^0.1" },                   // core version constraint
 *         "dependencies": { "Media": "^1.0" },              // optional: module name => version constraint
 *         "provider": "App\\Modules\\Blog\\BlogServiceProvider", // optional
 *         "permissions": ["blog.view", "blog.edit"]         // optional: must start with "<snake name>."
 *     }
 */
final readonly class ModuleManifest
{
    public const FILE = 'module.json';

    private const NAME_PATTERN = '/^[A-Z][A-Za-z0-9]{0,49}$/';

    private const SEMVER_PATTERN = '/^(0|[1-9]\d*)\.(0|[1-9]\d*)\.(0|[1-9]\d*)(-[0-9A-Za-z.-]+)?(\+[0-9A-Za-z.-]+)?$/';

    private const CLASS_PATTERN = '/^\\\\?[A-Za-z_][A-Za-z0-9_]*(\\\\[A-Za-z_][A-Za-z0-9_]*)*$/';

    private const PERMISSION_PATTERN = '/^[a-z][a-z0-9_]*\.[a-z][a-z0-9_]*$/';

    /**
     * @param  array<string, string>  $dependencies  module name => version constraint
     * @param  list<string>  $permissions
     */
    public function __construct(
        public string $name,
        public string $version,
        public string $coreConstraint,
        public array $dependencies,
        public ?string $provider,
        public array $permissions,
        public string $path,
    ) {}

    /**
     * @throws InvalidManifestException
     */
    public static function fromFile(string $file): self
    {
        $directory = dirname($file);
        $folder = basename($directory);

        if (! is_file($file) || ! is_readable($file)) {
            throw new InvalidManifestException($folder, $directory, ['module.json is missing or unreadable']);
        }

        try {
            $data = json_decode((string) file_get_contents($file), true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new InvalidManifestException($folder, $directory, ['not valid JSON ('.$e->getMessage().')']);
        }

        if (! is_array($data) || array_is_list($data)) {
            throw new InvalidManifestException($folder, $directory, ['must contain a JSON object']);
        }

        return self::fromArray($data, $directory);
    }

    /**
     * @param  array<mixed>  $data  decoded module.json
     * @param  string  $path  the module's folder
     *
     * @throws InvalidManifestException
     */
    public static function fromArray(array $data, string $path): self
    {
        $errors = [];
        $parser = new VersionParser;
        $folder = basename($path);

        $name = $data['name'] ?? null;
        if (! is_string($name) || $name === '') {
            $errors[] = 'missing required field "name"';
            $name = $folder;
        } elseif (preg_match(self::NAME_PATTERN, $name) !== 1) {
            $errors[] = sprintf('name "%s" must be StudlyCase letters and digits (max 50)', $name);
        } elseif ($name !== $folder) {
            $errors[] = sprintf('name "%s" must match its folder "%s"', $name, $folder);
        }

        $version = $data['version'] ?? null;
        if (! is_string($version) || $version === '') {
            $errors[] = 'missing required field "version"';
            $version = '';
        } elseif (preg_match(self::SEMVER_PATTERN, $version) !== 1) {
            $errors[] = sprintf('version "%s" is not a semantic version such as 1.0.0', $version);
        }

        $coreConstraint = '';
        $requires = $data['requires'] ?? null;
        if (! is_array($requires) || ! isset($requires['core'])) {
            $errors[] = 'missing required field "requires.core"';
        } elseif (! is_string($requires['core']) || ! self::isValidConstraint($parser, $requires['core'])) {
            $errors[] = 'requires.core is not a valid version constraint';
        } else {
            $coreConstraint = $requires['core'];
        }

        $dependencies = [];
        $rawDependencies = $data['dependencies'] ?? [];
        if (! is_array($rawDependencies) || ($rawDependencies !== [] && array_is_list($rawDependencies))) {
            $errors[] = '"dependencies" must be an object of module name => version constraint';
        } else {
            foreach ($rawDependencies as $dependency => $constraint) {
                $dependency = (string) $dependency;
                if (preg_match(self::NAME_PATTERN, $dependency) !== 1) {
                    $errors[] = sprintf('dependency name "%s" is not a valid module name', $dependency);
                } elseif ($dependency === $name) {
                    $errors[] = 'a module cannot depend on itself';
                } elseif (! is_string($constraint) || ! self::isValidConstraint($parser, $constraint)) {
                    $errors[] = sprintf('dependency "%s" has an invalid version constraint', $dependency);
                } else {
                    $dependencies[$dependency] = $constraint;
                }
            }
        }

        $provider = $data['provider'] ?? null;
        if ($provider !== null && (! is_string($provider) || preg_match(self::CLASS_PATTERN, $provider) !== 1)) {
            $errors[] = '"provider" must be a fully qualified class name';
            $provider = null;
        }

        $permissions = [];
        $rawPermissions = $data['permissions'] ?? [];
        $prefix = Str::snake($name).'.';
        if (! is_array($rawPermissions) || ! array_is_list($rawPermissions)) {
            $errors[] = '"permissions" must be a list of strings';
        } else {
            foreach ($rawPermissions as $permission) {
                if (! is_string($permission) || preg_match(self::PERMISSION_PATTERN, $permission) !== 1) {
                    $errors[] = sprintf(
                        'permission %s must look like "module.action"',
                        is_string($permission) ? '"'.$permission.'"' : '(not a string)',
                    );
                } elseif (! str_starts_with($permission, $prefix)) {
                    $errors[] = sprintf('permission "%s" must start with "%s"', $permission, $prefix);
                } elseif (in_array($permission, $permissions, true)) {
                    $errors[] = sprintf('permission "%s" is listed twice', $permission);
                } else {
                    $permissions[] = $permission;
                }
            }
        }

        if ($errors !== []) {
            throw new InvalidManifestException($name, $path, $errors);
        }

        return new self(
            name: $name,
            version: $version,
            coreConstraint: $coreConstraint,
            dependencies: $dependencies,
            provider: $provider === null ? null : ltrim($provider, '\\'),
            permissions: $permissions,
            path: $path,
        );
    }

    private static function isValidConstraint(VersionParser $parser, string $constraint): bool
    {
        if (trim($constraint) === '') {
            return false;
        }

        try {
            $parser->parseConstraints($constraint);

            return true;
        } catch (UnexpectedValueException) {
            return false;
        }
    }
}
