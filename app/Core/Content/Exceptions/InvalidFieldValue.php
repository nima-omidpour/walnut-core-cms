<?php

declare(strict_types=1);

namespace App\Core\Content\Exceptions;

use RuntimeException;

/**
 * A custom field value PrepareEntryFields cannot store; the message is shown under the field.
 *
 * @internal
 */
final class InvalidFieldValue extends RuntimeException {}
