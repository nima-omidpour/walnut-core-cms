<?php

declare(strict_types=1);

namespace App\Core\Modules\Exceptions;

use RuntimeException;

/**
 * Base class for every module kernel error. `$module` names the module the error is about.
 */
abstract class ModuleException extends RuntimeException
{
    public function __construct(
        public readonly string $module,
        string $message,
    ) {
        parent::__construct($message);
    }
}
