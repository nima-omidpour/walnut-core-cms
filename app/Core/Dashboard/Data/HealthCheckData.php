<?php

declare(strict_types=1);

namespace App\Core\Dashboard\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One health check. `key` is `scheduler`, `queue`, `queue_failed`, `sitemap`, `backup`, `debug`, `environment`,
 * `installer`, `https`, `media_probe` or `maintenance`; `status`
 * is `ok` or `warning`; `count` and `at` (ISO 8601, UTC) carry what the line says, when it has one.
 */
#[TypeScript]
final class HealthCheckData extends Data
{
    /**
     * @param  'ok'|'warning'  $status
     */
    public function __construct(
        public string $key,
        public string $status,
        public ?int $count = null,
        public ?string $at = null,
    ) {}
}
