<?php

declare(strict_types=1);

namespace App\Core\Content\Data;

use App\Core\Content\Blocks\BlockFieldType;
use App\Core\Content\Blocks\Field;
use App\Core\Content\Blocks\RichTextMark;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One field of a block type, for the admin's client-side checks and the generic block form.
 * `min`/`max` count characters for text, the value for integers and items for lists;
 * `pattern` is a regular expression (without anchors) for strings; `options` for enums;
 * `marks` for rich text; `fields` for the items of a list.
 */
#[TypeScript]
final class BlockFieldData extends Data
{
    /**
     * @param  list<string|int>|null  $options
     * @param  list<RichTextMark>|null  $marks
     * @param  list<BlockFieldData>|null  $fields
     */
    public function __construct(
        public string $name,
        public BlockFieldType $type,
        public string $label,
        public bool $required,
        public mixed $default,
        public ?int $min,
        public ?int $max,
        public ?string $pattern,
        public ?array $options,
        public ?array $marks,
        public ?array $fields,
    ) {}

    public static function fromField(Field $field): self
    {
        return new self(
            name: $field->name,
            type: $field->type,
            label: $field->getLabel(),
            required: $field->isRequired(),
            default: $field->defaultValue(),
            min: $field->getMin(),
            max: $field->getMax(),
            pattern: $field->getPattern(),
            options: $field->type === BlockFieldType::Enum ? $field->getOptions() : null,
            marks: $field->type === BlockFieldType::RichText ? $field->getMarks() : null,
            fields: $field->type === BlockFieldType::List
                ? array_map(fn (Field $item): self => self::fromField($item), $field->getFields())
                : null,
        );
    }
}
