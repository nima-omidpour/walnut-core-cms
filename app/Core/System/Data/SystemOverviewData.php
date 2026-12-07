<?php

declare(strict_types=1);

namespace App\Core\System\Data;

use App\Core\Dashboard\Data\HealthCheckData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The system screen: checks of the server, then the same service and security checks as the
 * dashboard's "Site health" card.
 */
#[TypeScript]
final class SystemOverviewData extends Data
{
    /**
     * @param  list<SystemCheckData>  $server
     * @param  list<HealthCheckData>  $site
     */
    public function __construct(
        public array $server,
        public array $site,
        public string $cms_version,
    ) {}
}
