<?php

declare(strict_types=1);

namespace App\Core\Translation\Exceptions;

use App\Core\Translation\Enums\TranslationError;
use RuntimeException;

/** The message holds the error's name only: never the key, the texts or the service's answer. */
final class TranslationFailed extends RuntimeException
{
    public function __construct(public readonly TranslationError $error)
    {
        parent::__construct('Automatic translation failed: '.$error->value);
    }
}
