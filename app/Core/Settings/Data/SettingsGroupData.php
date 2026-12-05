<?php

declare(strict_types=1);

namespace App\Core\Settings\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A settings group: the fields the admin draws and the current values. Secret values are never
 * here (the manager masks them).
 */
#[TypeScript]
final class SettingsGroupData extends Data
{
    /**
     * @param  list<SettingFieldData>  $fields
     * @param  array<string, mixed>  $values
     */
    public function __construct(
        public string $name,
        public array $fields,
        public array $values,
    ) {}
}
