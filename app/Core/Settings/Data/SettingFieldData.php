<?php

declare(strict_types=1);

namespace App\Core\Settings\Data;

use App\Core\Settings\SettingDefinition;
use App\Core\Settings\SettingType;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One setting as the admin draws it: key, type, how to draw it, whether it is a secret, and the
 * choices of a `select` field.
 */
#[TypeScript]
final class SettingFieldData extends Data
{
    /**
     * @param  list<SettingOptionData>|null  $options
     */
    public function __construct(
        public string $key,
        public SettingType $type,
        public string $widget,
        public bool $secret,
        /** Whether the field may be left empty (its rules allow null). */
        public bool $nullable = true,
        public ?array $options = null,
    ) {}

    public static function fromDefinition(string $key, SettingDefinition $definition): self
    {
        $options = $definition->options();
        $widget = $definition->widget ?? ($definition->type === SettingType::Boolean ? 'switch' : 'text');

        return new self(
            key: $key,
            type: $definition->type,
            widget: $widget,
            secret: $definition->secret,
            nullable: in_array('nullable', $definition->rules, true),
            options: $options === null ? null : array_map(
                fn (array $option): SettingOptionData => new SettingOptionData($option['value'], $option['label']),
                $options,
            ),
        );
    }
}
