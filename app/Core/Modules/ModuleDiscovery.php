<?php

declare(strict_types=1);

namespace App\Core\Modules;

use App\Core\Modules\Exceptions\InvalidManifestException;
use Closure;

/**
 * Finds modules by scanning <path>/<Name>/module.json.
 */
final class ModuleDiscovery
{
    /**
     * @param  (Closure(InvalidManifestException): void)|null  $onInvalid  called for each invalid
     *                                                                     manifest; when null the first one is thrown
     * @return array<string, ModuleManifest> keyed by module name, sorted by name
     *
     * @throws InvalidManifestException
     */
    public function discover(string $path, ?Closure $onInvalid = null): array
    {
        if (! is_dir($path)) {
            return [];
        }

        $files = glob(rtrim($path, '/\\').'/*/'.ModuleManifest::FILE) ?: [];
        sort($files);

        $manifests = [];

        foreach ($files as $file) {
            try {
                $manifest = ModuleManifest::fromFile($file);
                $manifests[$manifest->name] = $manifest;
            } catch (InvalidManifestException $e) {
                if ($onInvalid === null) {
                    throw $e;
                }

                $onInvalid($e);
            }
        }

        return $manifests;
    }
}
