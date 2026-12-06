<?php

declare(strict_types=1);

namespace App\Core\Dashboard\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** "Scheduled": the entries that go live next. */
#[TypeScript]
final class ScheduledCardData extends Data
{
    /**
     * @param  list<DashboardEntryData>  $entries  `at` is the publish time
     */
    public function __construct(public array $entries) {}
}
