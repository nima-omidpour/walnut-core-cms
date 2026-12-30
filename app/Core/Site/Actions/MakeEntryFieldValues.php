<?php

declare(strict_types=1);

namespace App\Core\Site\Actions;

use App\Core\Content\Blocks\Media\MediaResolver;
use App\Core\Content\Models\Entry;
use App\Core\Content\Types\ContentFieldType;
use App\Core\Site\Support\PublicFormat;
use App\Core\Site\View\EntryFieldValue;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * The filled custom fields of an entry for its public page (task 3.2), in the order the content
 * type declares them: numbers and dates in the site's language (Jalali dates and Persian digits
 * in Persian), yes or no for a switch, the option's label for a select, and the image for a media
 * field (all images in one query). Empty fields, and values that no longer pass their field's
 * rules, are left out. So are lists and references: they are data for the type's own template,
 * which reads them from `$entry->fields`.
 */
final class MakeEntryFieldValues
{
    public function __construct(private readonly MediaResolver $media) {}

    /**
     * @return list<EntryFieldValue>
     */
    public function handle(Entry $entry): array
    {
        $type = $entry->contentType();
        $stored = $entry->fields ?? [];

        $imageIds = [];
        foreach ($type->fields as $field) {
            $value = $stored[$field->name] ?? null;
            if ($field->type === ContentFieldType::Media && is_int($value) && $value > 0) {
                $imageIds[] = $value;
            }
        }
        $images = $imageIds === [] ? [] : $this->media->images($imageIds);

        $values = [];
        foreach ($type->fields as $field) {
            $value = $stored[$field->name] ?? null;
            if ($value === null || $value === '') {
                continue;
            }
            $label = __($field->label);
            $item = match ($field->type) {
                ContentFieldType::Text, ContentFieldType::Textarea => is_string($value)
                    ? new EntryFieldValue($field->name, $label, $field->type->value, $value, $value)
                    : null,
                ContentFieldType::Number => is_int($value) || is_float($value)
                    ? new EntryFieldValue($field->name, $label, $field->type->value, PublicFormat::number(is_int($value) ? $value : (string) $value), $value)
                    : null,
                ContentFieldType::Boolean => is_bool($value)
                    ? new EntryFieldValue($field->name, $label, $field->type->value, $value ? __('Yes') : __('No'), $value)
                    : null,
                ContentFieldType::Select => is_string($value) && isset($field->options[$value])
                    ? new EntryFieldValue($field->name, $label, $field->type->value, __($field->options[$value]), $value)
                    : null,
                ContentFieldType::Url => is_string($value) && preg_match('#^https?://[^/?\#\s]+#i', $value) === 1
                    ? new EntryFieldValue($field->name, $label, $field->type->value, $value, $value, url: $value)
                    : null,
                ContentFieldType::Date => self::date($field->name, $label, $value),
                ContentFieldType::Media => is_int($value) && isset($images[$value])
                    ? new EntryFieldValue($field->name, $label, $field->type->value, $images[$value]->alt, $value, image: $images[$value])
                    : null,
                ContentFieldType::List, ContentFieldType::Reference => null,
            };
            if ($item !== null) {
                $values[] = $item;
            }
        }

        return $values;
    }

    private static function date(string $name, string $label, mixed $value): ?EntryFieldValue
    {
        if (! is_string($value)) {
            return null;
        }
        try {
            // A calendar day: noon UTC is the same day in Tehran.
            $day = Carbon::createFromFormat('!Y-m-d', $value, 'UTC');
        } catch (Throwable) {
            return null;
        }
        if (! $day instanceof Carbon) {
            return null;
        }

        return new EntryFieldValue($name, $label, 'date', PublicFormat::date($day->setTime(12, 0)), $value);
    }
}
