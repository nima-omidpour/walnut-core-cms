<?php

declare(strict_types=1);

namespace App\Core\Content\Data;

use App\Core\Content\Types\ContentField;
use App\Core\Content\Types\ContentFieldType;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A custom field of a content type, for the editor's generated "Details" section (task 3.2). The
 * server checks every value again (PrepareEntryFields).
 */
#[TypeScript]
final class ContentFieldData extends Data
{
    /**
     * @param  list<ContentOptionData>|null  $options  select only
     */
    public function __construct(
        public string $name,
        public ContentFieldType $type,
        public string $label,
        /** Must be filled before the entry is published or scheduled. */
        public bool $required,
        public ?string $help,
        public ?array $options,
        /** number: smallest value; text and textarea: shortest length. */
        public int|float|null $min,
        /** number: largest value; text and textarea: longest length. */
        public int|float|null $max,
        /** number: whether decimals are allowed. */
        public bool $decimals,
    ) {}

    public static function fromField(ContentField $field): self
    {
        $options = null;
        if ($field->type === ContentFieldType::Select) {
            $options = [];
            foreach ($field->options as $value => $label) {
                $options[] = new ContentOptionData((string) $value, __($label));
            }
        }

        return new self(
            name: $field->name,
            type: $field->type,
            label: __($field->label),
            required: $field->required,
            help: $field->help !== null ? __($field->help) : null,
            options: $options,
            min: $field->min,
            max: $field->max,
            decimals: $field->decimals,
        );
    }
}
