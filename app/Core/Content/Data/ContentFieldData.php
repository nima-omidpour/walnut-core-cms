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
     * @param  list<ContentFieldData>|null  $fields  list only: the fields of each row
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
        /** number: largest value; text and textarea: longest length; list: most rows. */
        public int|float|null $max,
        /** number: whether decimals are allowed. */
        public bool $decimals,
        public ?array $fields,
        /** reference: the list field whose rows can be chosen, by their `id`. */
        public ?string $of,
        /** list: how to add many rows at once; null when it cannot. */
        public ?ListNumberingData $numbering,
        /** text: what a value usually looks like (a regular expression without anchors, tested with Latin digits). */
        public ?string $pattern,
        /** text: said beside a value unlike the pattern, which is saved all the same. */
        public ?string $warning,
        /** text: the map a place can be picked on (ADR 0024). */
        public ?ContentFieldMapData $map,
    ) {}

    public static function fromField(ContentField $field): self
    {
        $map = $field->mapView();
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
            fields: $field->type === ContentFieldType::List
                ? array_map(fn (ContentField $item): self => self::fromField($item), $field->fields)
                : null,
            of: $field->of,
            numbering: $field->numbering === null ? null : new ListNumberingData($field->numbering->group, $field->numbering->number),
            pattern: $field->pattern,
            warning: $field->warning !== null ? __($field->warning) : null,
            map: $map === null ? null : ContentFieldMapData::fromView($map, $field->fills),
        );
    }
}
