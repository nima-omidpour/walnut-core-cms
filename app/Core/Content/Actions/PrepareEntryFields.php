<?php

declare(strict_types=1);

namespace App\Core\Content\Actions;

use App\Core\Content\Enums\EntryStatus;
use App\Core\Content\Exceptions\InvalidFieldValue;
use App\Core\Content\Models\Entry;
use App\Core\Content\Types\ContentField;
use App\Core\Content\Types\ContentFieldType;
use App\Core\Content\Types\ContentType;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Turns submitted custom fields (`fields`) into what is stored, by the entry's content type
 * (task 3.2): each declared field is checked and normalised (numbers to numbers, empty text to
 * null, dates to `Y-m-d`), the featured image is kept when the type has one, and anything the
 * type does not declare is dropped. Every problem is reported at once, keyed `fields.<name>`.
 *
 * Required fields may be empty while an entry is a draft or waiting for review; `assertComplete`
 * checks them when the entry is published or scheduled, and when a public entry is saved.
 */
final class PrepareEntryFields
{
    private const URL_MAX = 2048;

    /**
     * @param  array<string, mixed>|null  $fields  submitted fields
     * @return array<string, mixed>|null the fields to store, or null when there are none
     *
     * @throws ValidationException
     */
    public function handle(ContentType $type, ?array $fields): ?array
    {
        $fields ??= [];
        $stored = [];
        $errors = [];

        if ($type->featuredImage && array_key_exists('featured_image', $fields)) {
            $image = $fields['featured_image'];
            if ($image !== null && (! is_int($image) || $image < 1)) {
                $errors['fields.featured_image'] = [__('Choose a file from the media library.')];
            } elseif ($image !== null) {
                $stored['featured_image'] = $image;
            }
        }

        foreach ($type->fields as $field) {
            if (! array_key_exists($field->name, $fields)) {
                continue;
            }
            try {
                $value = $this->normalize($field, $fields[$field->name]);
            } catch (InvalidFieldValue $e) {
                $errors['fields.'.$field->name] = [$e->getMessage()];

                continue;
            }
            if ($value !== null) {
                $stored[$field->name] = $value;
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $stored === [] ? null : $stored;
    }

    /**
     * Refuses a public entry (or one about to become public) whose required fields are empty.
     *
     * @throws ValidationException
     */
    public function assertComplete(ContentType $type, Entry $entry): void
    {
        $errors = [];
        foreach ($type->fields as $field) {
            if ($field->required && self::isEmpty($entry->fields[$field->name] ?? null)) {
                $errors['fields.'.$field->name] = [__('Fill in “:field” before publishing.', ['field' => __($field->label)])];
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /** Whether saving an entry in this status must leave its required fields filled. */
    public static function mustBeComplete(EntryStatus $status): bool
    {
        return in_array($status, [EntryStatus::Published, EntryStatus::Scheduled], true);
    }

    /**
     * @throws InvalidFieldValue
     */
    private function normalize(ContentField $field, mixed $value): mixed
    {
        if (is_string($value) && $field->type !== ContentFieldType::Textarea) {
            $value = trim($value);
        }
        if ($value === null || $value === '') {
            return null;
        }

        return match ($field->type) {
            ContentFieldType::Text, ContentFieldType::Textarea => $this->text($field, $value),
            ContentFieldType::Number => $this->number($field, $value),
            ContentFieldType::Boolean => $this->boolean($value),
            ContentFieldType::Select => $this->select($field, $value),
            ContentFieldType::Url => $this->url($value),
            ContentFieldType::Date => $this->date($value),
            ContentFieldType::Media => $this->media($value),
        };
    }

    /**
     * @throws InvalidFieldValue
     */
    private function text(ContentField $field, mixed $value): ?string
    {
        if (! is_string($value)) {
            throw new InvalidFieldValue(__('Enter text.'));
        }
        // Line breaks are kept in a textarea; other control characters are never stored.
        $value = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value);
        if ($field->type === ContentFieldType::Text) {
            $value = (string) preg_replace('/\s+/u', ' ', $value);
        }
        if (trim($value) === '') {
            return null;
        }

        $length = mb_strlen($value, 'UTF-8');
        if ($field->max !== null && $length > $field->max) {
            throw new InvalidFieldValue(__('At most :max characters.', ['max' => (int) $field->max]));
        }
        if ($field->min !== null && $length < $field->min) {
            throw new InvalidFieldValue(__('At least :min characters.', ['min' => (int) $field->min]));
        }

        return $value;
    }

    /**
     * @throws InvalidFieldValue
     */
    private function number(ContentField $field, mixed $value): int|float
    {
        if (is_string($value) && is_numeric($value)) {
            $value = $value + 0;
        }
        if (is_float($value) && ! $field->decimals && floor($value) === $value && abs($value) < PHP_INT_MAX) {
            $value = (int) $value;
        }
        if (! is_int($value) && ! (is_float($value) && $field->decimals && is_finite($value))) {
            throw new InvalidFieldValue($field->decimals ? __('Enter a number.') : __('Enter a whole number.'));
        }
        if ($field->min !== null && $value < $field->min) {
            throw new InvalidFieldValue(__('At least :min.', ['min' => $field->min]));
        }
        if ($field->max !== null && $value > $field->max) {
            throw new InvalidFieldValue(__('At most :max.', ['max' => $field->max]));
        }

        return $value;
    }

    /**
     * @throws InvalidFieldValue
     */
    private function boolean(mixed $value): bool
    {
        return match (true) {
            is_bool($value) => $value,
            $value === 1, $value === '1', $value === 'true' => true,
            $value === 0, $value === '0', $value === 'false' => false,
            default => throw new InvalidFieldValue(__('Choose yes or no.')),
        };
    }

    /**
     * @throws InvalidFieldValue
     */
    private function select(ContentField $field, mixed $value): string
    {
        if (is_int($value)) {
            $value = (string) $value;
        }
        if (! is_string($value) || ! array_key_exists($value, $field->options)) {
            throw new InvalidFieldValue(__('Choose one of the options.'));
        }

        return $value;
    }

    /**
     * @throws InvalidFieldValue
     */
    private function url(mixed $value): string
    {
        if (! is_string($value)
            || strlen($value) > self::URL_MAX
            || preg_match('/[\x00-\x20\x7F]/', $value) === 1
            || preg_match('#^https?://[^/?\#]+#i', $value) !== 1) {
            throw new InvalidFieldValue(__('The address must start with http:// or https://.'));
        }

        return $value;
    }

    /**
     * @throws InvalidFieldValue
     */
    private function date(mixed $value): string
    {
        if (! is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            throw new InvalidFieldValue(__('Choose a date.'));
        }
        try {
            $date = Carbon::createFromFormat('!Y-m-d', $value, 'UTC');
        } catch (Throwable) {
            $date = null;
        }
        if (! $date instanceof Carbon || $date->format('Y-m-d') !== $value) {
            throw new InvalidFieldValue(__('Choose a date.'));
        }

        return $value;
    }

    /**
     * @throws InvalidFieldValue
     */
    private function media(mixed $value): int
    {
        if (is_string($value) && ctype_digit($value)) {
            $value = (int) $value;
        }
        if (! is_int($value) || $value < 1) {
            throw new InvalidFieldValue(__('Choose a file from the media library.'));
        }

        return $value;
    }

    private static function isEmpty(mixed $value): bool
    {
        return $value === null || $value === '' || $value === [];
    }
}
