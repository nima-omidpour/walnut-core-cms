<?php

declare(strict_types=1);

namespace App\Core\Modules\Exceptions;

/**
 * A module.json file is missing, unreadable or does not pass validation.
 */
final class InvalidManifestException extends ModuleException
{
    /**
     * @param  list<string>  $errors
     */
    public function __construct(
        string $module,
        public readonly string $path,
        public readonly array $errors,
    ) {
        parent::__construct(
            $module,
            sprintf('Invalid module.json for module "%s" in %s: %s.', $module, $path, implode('; ', $errors)),
        );
    }
}
