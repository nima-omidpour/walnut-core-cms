<?php

declare(strict_types=1);

namespace App\Core\Content\Blocks;

use Closure;
use LogicException;

/**
 * One attribute of a block: its type, default and limits (ADR 0007). Block types declare their
 * fields with the static constructors and the fluent modifiers:
 *
 *     Field::enum('level', [2, 3, 4])->default(2)->label(__('Level'))
 *
 * `normalise()` checks a submitted value and returns what is stored: a missing or null value
 * becomes the default, so every stored block has all of its fields.
 */
final class Field
{
    public const NAME_PATTERN = '/^[a-z][a-z0-9_]*$/';

    private const DEFAULT_MAX = [
        'string' => 255,
        'text' => 5000,
        'rich_text' => 10000,
        'url' => SafeUrl::MAX_LENGTH,
        'list' => 50,
    ];

    private string $label;

    private bool $required = false;

    private mixed $default = null;

    private ?int $min = null;

    private ?int $max = null;

    private ?string $pattern = null;

    /** @var list<string|int> */
    private array $options = [];

    /** @var list<RichTextMark> */
    private array $marks;

    /** @var list<Field> */
    private array $fields = [];

    private function __construct(public readonly string $name, public readonly BlockFieldType $type)
    {
        if (preg_match(self::NAME_PATTERN, $name) !== 1) {
            throw new LogicException(sprintf('Block field name "%s" must be lower-case letters, digits and underscores.', $name));
        }

        $this->label = $name;
        $this->max = self::DEFAULT_MAX[$type->value] ?? null;
        $this->marks = RichTextMark::cases();
    }

    public static function string(string $name): self
    {
        return new self($name, BlockFieldType::String);
    }

    public static function text(string $name): self
    {
        return new self($name, BlockFieldType::Text);
    }

    public static function richText(string $name): self
    {
        return new self($name, BlockFieldType::RichText);
    }

    public static function integer(string $name): self
    {
        return new self($name, BlockFieldType::Integer);
    }

    public static function boolean(string $name): self
    {
        return new self($name, BlockFieldType::Boolean);
    }

    /**
     * @param  list<string|int>  $options  the first one is the default unless another is set
     */
    public static function enum(string $name, array $options): self
    {
        if ($options === [] || count(array_unique($options, SORT_REGULAR)) !== count($options)) {
            throw new LogicException(sprintf('Enum field "%s" needs a list of distinct options.', $name));
        }

        $field = new self($name, BlockFieldType::Enum);
        $field->options = $options;

        return $field;
    }

    public static function url(string $name): self
    {
        return new self($name, BlockFieldType::Url);
    }

    /** An image from the media library: the stored value is its id, or null for none. */
    public static function media(string $name): self
    {
        return new self($name, BlockFieldType::Media);
    }

    /**
     * @param  list<Field>  $fields  the fields of each item
     */
    public static function list(string $name, array $fields): self
    {
        $field = new self($name, BlockFieldType::List);
        $field->fields = self::assertDistinct($fields, sprintf('list field "%s"', $name));

        return $field;
    }

    public function label(string $label): self
    {
        $this->label = $label;

        return $this;
    }

    /** The value may not be empty (an empty string, empty rich text or empty list). */
    public function required(bool $required = true): self
    {
        $this->required = $required;

        return $this;
    }

    /**
     * The value a new block starts with. Give a closure when it has to be looked up, such as a
     * media item's id: fields are declared while the application boots, so it is only called when
     * the default is needed.
     */
    public function default(mixed $value): self
    {
        $this->default = $value;

        return $this;
    }

    /** Minimum: characters for text, value for integers, items for lists. */
    public function min(int $min): self
    {
        $this->min = $min;

        return $this;
    }

    /** Maximum: characters for text, value for integers, items for lists. */
    public function max(int $max): self
    {
        $this->max = $max;

        return $this;
    }

    /**
     * A regular expression the whole value must match (strings only), without delimiters or
     * anchors. It is also used by the admin, so keep to syntax PHP and JavaScript share
     * (`\p{L}` works in both with the `u` flag).
     */
    public function pattern(string $pattern): self
    {
        $this->pattern = $pattern;

        return $this;
    }

    /**
     * @param  list<RichTextMark>  $marks  the formatting allowed in rich text
     */
    public function marks(array $marks): self
    {
        $this->marks = $marks;

        return $this;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function isRequired(): bool
    {
        return $this->required;
    }

    /** The value stored when none is given. */
    public function defaultValue(): mixed
    {
        $default = $this->default instanceof Closure ? ($this->default)() : $this->default;

        if ($default !== null) {
            return $default;
        }

        return match ($this->type) {
            BlockFieldType::String, BlockFieldType::Text, BlockFieldType::Url => '',
            BlockFieldType::RichText, BlockFieldType::List => [],
            BlockFieldType::Boolean => false,
            BlockFieldType::Enum => $this->options[0],
            BlockFieldType::Integer, BlockFieldType::Media => null,
        };
    }

    public function getMin(): ?int
    {
        return $this->min;
    }

    public function getMax(): ?int
    {
        return $this->max;
    }

    public function getPattern(): ?string
    {
        return $this->pattern;
    }

    /**
     * @return list<string|int>
     */
    public function getOptions(): array
    {
        return $this->options;
    }

    /**
     * @return list<RichTextMark>
     */
    public function getMarks(): array
    {
        return $this->marks;
    }

    /**
     * @return list<Field>
     */
    public function getFields(): array
    {
        return $this->fields;
    }

    /**
     * Checks a submitted value and returns the value to store. Problems are added to $errors
     * under $path; the returned value is then the default.
     */
    public function normalise(mixed $value, string $path, BlockErrors $errors): mixed
    {
        $value ??= $this->defaultValue();

        $result = match ($this->type) {
            BlockFieldType::String => $this->checkString($value, false, $path, $errors),
            BlockFieldType::Text => $this->checkString($value, true, $path, $errors),
            BlockFieldType::RichText => RichText::normalise($value, $this, $path, $errors),
            BlockFieldType::Integer => $this->checkInteger($value, $path, $errors),
            BlockFieldType::Boolean => is_bool($value) ? $value : $this->fail($path, __('This field must be true or false.'), $errors),
            BlockFieldType::Enum => in_array($value, $this->options, true) ? $value : $this->fail($path, __('This field is not one of the allowed values.'), $errors),
            BlockFieldType::Url => $this->checkUrl($value, $path, $errors),
            BlockFieldType::Media => $value === null || (is_int($value) && $value > 0) ? $value : $this->fail($path, __('This field must be an item of the media library.'), $errors),
            BlockFieldType::List => $this->checkList($value, $path, $errors),
        };

        if ($this->required && ! $errors->has($path) && in_array($result, ['', [], null], true)) {
            $errors->add($path, __('This field is required.'));
        }

        return $result;
    }

    /**
     * Checks an object of field values (block attributes or a list item): unknown keys are
     * refused and missing ones get their default. Values are returned in field order.
     *
     * @param  list<Field>  $fields
     * @return array<string, mixed>
     */
    public static function normaliseObject(array $fields, mixed $values, string $path, BlockErrors $errors): array
    {
        if (! is_array($values) || ($values !== [] && array_is_list($values))) {
            $errors->add($path, __('This field must be an object.'));
            $values = [];
        }

        $known = [];
        $result = [];
        foreach ($fields as $field) {
            $known[$field->name] = true;
            $value = $values[$field->name] ?? null;
            $cleared = $value === null && array_key_exists($field->name, $values);

            // A text or image sent as null was removed by the editor (requests also turn empty
            // text into null), so it must not come back as the field's default.
            if ($cleared && $field->type === BlockFieldType::Media) {
                if ($field->required) {
                    $errors->add($path.'.'.$field->name, __('This field is required.'));
                }
                $result[$field->name] = null;

                continue;
            }

            if ($cleared && $field->isText()) {
                $value = '';
            }

            $result[$field->name] = $field->normalise($value, $path.'.'.$field->name, $errors);
        }

        foreach (array_keys($values) as $key) {
            if (! isset($known[$key])) {
                $errors->add($path.'.'.$key, __('This field is not part of this block.'));
            }
        }

        return $result;
    }

    /**
     * The ids held by the media fields among these values, including those in list items, so
     * their images can be loaded in one query.
     *
     * @param  list<Field>  $fields
     * @param  array<mixed>  $values  block attributes or a list item
     * @return list<int>
     */
    public static function mediaIds(array $fields, array $values): array
    {
        $ids = [];
        foreach ($fields as $field) {
            $value = $values[$field->name] ?? null;

            if ($field->type === BlockFieldType::Media && is_int($value) && $value > 0) {
                $ids[] = $value;
            } elseif ($field->type === BlockFieldType::List && is_array($value)) {
                foreach ($value as $item) {
                    if (is_array($item)) {
                        array_push($ids, ...self::mediaIds($field->fields, $item));
                    }
                }
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * @param  list<Field>  $fields
     * @return list<Field>
     */
    public static function assertDistinct(array $fields, string $owner): array
    {
        $names = array_map(fn (Field $field): string => $field->name, $fields);
        if (count(array_unique($names)) !== count($names)) {
            throw new LogicException(sprintf('%s declares the same field name twice.', ucfirst($owner)));
        }

        return $fields;
    }

    private function isText(): bool
    {
        return in_array($this->type, [BlockFieldType::String, BlockFieldType::Text, BlockFieldType::Url], true);
    }

    private function checkString(mixed $value, bool $multiline, string $path, BlockErrors $errors): string
    {
        if (! is_string($value) || mb_check_encoding($value, 'UTF-8') === false) {
            return $this->failString($path, __('This field must be text.'), $errors);
        }

        // Plain text keeps line breaks (and tabs) only where several lines are allowed.
        $control = $multiline ? '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/' : '/[\x00-\x1F\x7F]/';
        if (preg_match($control, $value) === 1) {
            return $this->failString($path, __('This field contains characters that are not allowed.'), $errors);
        }

        $length = mb_strlen($value);
        if ($this->max !== null && $length > $this->max) {
            return $this->failString($path, __('This field may not be longer than :max characters.', ['max' => $this->max]), $errors);
        }
        if ($this->min !== null && $value !== '' && $length < $this->min) {
            return $this->failString($path, __('This field must be at least :min characters.', ['min' => $this->min]), $errors);
        }
        if ($this->pattern !== null && $value !== '' && preg_match('/^(?:'.str_replace('/', '\/', $this->pattern).')$/u', $value) !== 1) {
            return $this->failString($path, __('This field is not in the right format.'), $errors);
        }

        return $value;
    }

    private function checkInteger(mixed $value, string $path, BlockErrors $errors): mixed
    {
        if ($value === null) {
            return null;
        }
        if (! is_int($value)) {
            return $this->fail($path, __('This field must be a whole number.'), $errors);
        }
        if (($this->min !== null && $value < $this->min) || ($this->max !== null && $value > $this->max)) {
            return $this->fail($path, __('This number is out of range.'), $errors);
        }

        return $value;
    }

    private function checkUrl(mixed $value, string $path, BlockErrors $errors): string
    {
        $url = $this->checkString($value, false, $path, $errors);
        if ($url !== '' && ! SafeUrl::isAllowed($url)) {
            return $this->failString($path, __('This link is not allowed. Use an http(s), mailto: or tel: link, or a path on this site.'), $errors);
        }

        return $url;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function checkList(mixed $value, string $path, BlockErrors $errors): array
    {
        if (! is_array($value) || ! array_is_list($value)) {
            $errors->add($path, __('This field must be a list.'));

            return [];
        }
        if ($this->max !== null && count($value) > $this->max) {
            $errors->add($path, __('This list may not have more than :max items.', ['max' => $this->max]));

            return [];
        }
        if ($this->min !== null && $value !== [] && count($value) < $this->min) {
            $errors->add($path, __('This list must have at least :min items.', ['min' => $this->min]));

            return [];
        }

        $items = [];
        foreach ($value as $index => $item) {
            $items[] = self::normaliseObject($this->fields, $item, $path.'.'.$index, $errors);
        }

        return $items;
    }

    private function failString(string $path, string $message, BlockErrors $errors): string
    {
        $default = $this->fail($path, $message, $errors);

        return is_string($default) ? $default : '';
    }

    /**
     * Records the problem and returns the default, so normalising can carry on and report
     * every problem at once.
     */
    private function fail(string $path, string $message, BlockErrors $errors): mixed
    {
        $errors->add($path, $message);

        return $this->defaultValue();
    }
}
