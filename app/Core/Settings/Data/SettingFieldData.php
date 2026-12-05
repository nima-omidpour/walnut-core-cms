<?php

declare(strict_types=1);

namespace App\Core\Settings\Data;

use App\Core\Settings\SettingDefinition;
use App\Core\Settings\SettingType;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** One setting as the admin draws it: key, type, how to draw it, and whether it is a secret. */
#[TypeScript]
final class SettingFieldData extends Data
{
    public function __construct(
        public string $key,
        public SettingType $type,
        public string $widget,
        public bool $secret,
    ) {}

    public static function fromDefinition(string $key, SettingDefinition $definition): self
    {
        $widget = $definition->widget ?? ($definition->type === SettingType::Boolean ? 'switch' : 'text');

        return new self(
            key: $key,
            type: $definition->type,
            widget: $widget,
            secret: $definition->secret,
        );
    }
}
