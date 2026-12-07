<?php

declare(strict_types=1);

namespace App\Core\System\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One check of the server itself. `key` is `php`, `extensions`, `disk` or `writable`. `value` says
 * what was found: the PHP version, the missing extensions or folders, or the free bytes.
 * `status` is `ok` or `warning`.
 */
#[TypeScript]
final class SystemCheckData extends Data
{
    public function __construct(
        public string $key,
        public string $status,
        public ?string $value = null,
    ) {}
}
