<?php

declare(strict_types=1);

namespace App\Core\Content\Types;

use InvalidArgumentException;

/**
 * One custom field of a content type (task 3.2), stored in the entry's `fields` JSON under its
 * name. Declared in code; build it with the named constructors:
 *
 *     ContentField::text('client', 'Client', required: true, max: 120)
 *     ContentField::select('service', 'Service', ['web' => 'Website', 'brand' => 'Branding'])
 *     ContentField::media('logo', 'Logo')
 *     ContentField::list('sizes', 'Sizes', [ContentField::text('name', 'Name', required: true)])
 *     ContentField::reference('main_size', 'Main size', of: 'sizes')
 *
 * Labels are source strings passed through `__()` when the admin asks for them, so a module
 * translates them in its own `lang/fa.json`. A required field may be empty in a draft; it must
 * be filled before the entry is published or scheduled.
 */
final readonly class ContentField
{
    /** Built-in keys in `fields` that a declared field may not reuse. */
    public const RESERVED_NAMES = ['featured_image'];

    private const NAME_PATTERN = '/^[a-z][a-z0-9_]{0,49}$/';

    /** Longest value a text field may hold when it sets no `max` of its own. */
    public const TEXT_MAX = 255;

    public const TEXTAREA_MAX = 5000;

    /** Rows a list may hold when it sets no `max` of its own, and the most it may set. */
    public const LIST_MAX = 50;

    public const LIST_LIMIT = 1000;

    /** The key in a stored row that names it; references and translations rely on it. */
    public const ROW_ID = 'id';

    /**
     * @param  array<string, string>  $options  select: stored value => label
     * @param  int|float|null  $min  number: smallest value; text and textarea: shortest length
     * @param  int|float|null  $max  number: largest value; text and textarea: longest length; list: most rows
     * @param  list<self>  $fields  list: the fields of each row
     * @param  string|null  $of  reference: the list whose rows can be chosen
     * @param  ListNumbering|null  $numbering  list: how the editor adds many rows at once
     * @param  string|null  $pattern  text outside a list: what a value usually looks like, as a regular expression that PHP and JavaScript both read, without delimiters or anchors. It is tested with Latin digits, "." and ","
     * @param  string|null  $warning  text: what the editor says beside a value unlike the pattern; it is saved all the same
     * @param  class-string<MapSource>|null  $map  text outside a list: the map a place is picked on; the value becomes "37.28080, 49.58320" (latitude, longitude)
     * @param  list<string>  $fills  text with a map: other text fields of the type that the picked place can fill in
     */
    public function __construct(
        public string $name,
        public ContentFieldType $type,
        public string $label,
        public bool $required = false,
        public ?string $help = null,
        public array $options = [],
        public int|float|null $min = null,
        public int|float|null $max = null,
        /** number: whether decimals are allowed. */
        public bool $decimals = false,
        public array $fields = [],
        public ?string $of = null,
        public ?ListNumbering $numbering = null,
        public ?string $pattern = null,
        public ?string $warning = null,
        public ?string $map = null,
        public array $fills = [],
    ) {
        if (preg_match(self::NAME_PATTERN, $name) !== 1 || in_array($name, self::RESERVED_NAMES, true)) {
            throw new InvalidArgumentException("Invalid content field name \"{$name}\": use lower-case letters, digits and _, starting with a letter.");
        }
        if ($type === ContentFieldType::Select && $options === []) {
            throw new InvalidArgumentException("The select field \"{$name}\" needs at least one option.");
        }
        if ($min !== null && $max !== null && $min > $max) {
            throw new InvalidArgumentException("The field \"{$name}\" has a minimum above its maximum.");
        }
        if ($type === ContentFieldType::Reference && $of === null) {
            throw new InvalidArgumentException("The reference field \"{$name}\" needs the list it chooses from.");
        }
        if (($pattern === null) !== ($warning === null) || ($pattern !== null && $type !== ContentFieldType::Text)) {
            throw new InvalidArgumentException("The field \"{$name}\" needs both a pattern and a warning, and must be a text field, to warn about a value.");
        }
        if ($map !== null && ($type !== ContentFieldType::Text || ! is_subclass_of($map, MapSource::class))) {
            throw new InvalidArgumentException("The field \"{$name}\" must be a text field, and its map a MapSource, to pick a place.");
        }
        if ($fills !== [] && $map === null) {
            throw new InvalidArgumentException("The field \"{$name}\" needs a map to fill in other fields.");
        }
        if ($type === ContentFieldType::List) {
            $this->checkList();
        }
    }

    /**
     * With `$pattern` and `$warning` the editor warns about a value that looks wrong, such as a
     * mistyped code. With `$map` a place can be picked on a map, which can fill in other fields.
     *
     * @param  class-string<MapSource>|null  $map
     * @param  list<string>  $fills
     */
    public static function text(string $name, string $label, bool $required = false, ?int $max = null, ?string $help = null, ?string $pattern = null, ?string $warning = null, ?string $map = null, array $fills = []): self
    {
        return new self($name, ContentFieldType::Text, $label, $required, $help, max: $max ?? self::TEXT_MAX, pattern: $pattern, warning: $warning, map: $map, fills: $fills);
    }

    public static function textarea(string $name, string $label, bool $required = false, ?int $max = null, ?string $help = null): self
    {
        return new self($name, ContentFieldType::Textarea, $label, $required, $help, max: $max ?? self::TEXTAREA_MAX);
    }

    public static function number(string $name, string $label, bool $required = false, int|float|null $min = null, int|float|null $max = null, bool $decimals = false, ?string $help = null): self
    {
        return new self($name, ContentFieldType::Number, $label, $required, $help, min: $min, max: $max, decimals: $decimals);
    }

    /** A switch; never "required" (off is a value). */
    public static function boolean(string $name, string $label, ?string $help = null): self
    {
        return new self($name, ContentFieldType::Boolean, $label, false, $help);
    }

    /**
     * @param  array<string, string>  $options  stored value => label
     */
    public static function select(string $name, string $label, array $options, bool $required = false, ?string $help = null): self
    {
        return new self($name, ContentFieldType::Select, $label, $required, $help, options: $options);
    }

    /** An http(s) address. */
    public static function url(string $name, string $label, bool $required = false, ?string $help = null): self
    {
        return new self($name, ContentFieldType::Url, $label, $required, $help);
    }

    public static function date(string $name, string $label, bool $required = false, ?string $help = null): self
    {
        return new self($name, ContentFieldType::Date, $label, $required, $help);
    }

    /** A file from the media library, usually an image. */
    public static function media(string $name, string $label, bool $required = false, ?string $help = null): self
    {
        return new self($name, ContentFieldType::Media, $label, $required, $help);
    }

    /**
     * Rows with the same fields, edited as a table. The first text field names a row where it is
     * chosen or reported. A required select in a row starts at its first option.
     *
     * @param  list<self>  $fields  any type but another list
     */
    public static function list(string $name, string $label, array $fields, bool $required = false, ?int $max = null, ?string $help = null, ?ListNumbering $numbering = null): self
    {
        return new self($name, ContentFieldType::List, $label, $required, $help, max: $max ?? self::LIST_MAX, fields: $fields, numbering: $numbering);
    }

    /** One row of the list field `$of` of the same entry. A row that is removed is no longer chosen. */
    public static function reference(string $name, string $label, string $of, bool $required = false, ?string $help = null): self
    {
        return new self($name, ContentFieldType::Reference, $label, $required, $help, of: $of);
    }

    /** The map a place is picked on, or null when the field has none. */
    public function mapView(): ?MapView
    {
        if ($this->map === null) {
            return null;
        }
        /** @var MapSource $source */
        $source = app($this->map);

        return $source->map();
    }

    private function checkList(): void
    {
        $types = [];
        foreach ($this->fields as $field) {
            if ($field->type === ContentFieldType::List || $field->name === self::ROW_ID || isset($types[$field->name])) {
                throw new InvalidArgumentException("The list \"{$this->name}\" cannot have the row field \"{$field->name}\": it is another list, a reserved name or declared twice.");
            }
            if ($field->map !== null) {
                throw new InvalidArgumentException("The row field \"{$field->name}\" of the list \"{$this->name}\" cannot have a map.");
            }
            if ($field->pattern !== null) {
                throw new InvalidArgumentException("The row field \"{$field->name}\" of the list \"{$this->name}\" cannot have a pattern: the table of rows shows no warnings.");
            }
            $types[$field->name] = $field->type;
        }
        if ($types === []) {
            throw new InvalidArgumentException("The list \"{$this->name}\" needs at least one row field.");
        }
        if ($this->max === null || $this->max < 1 || $this->max > self::LIST_LIMIT) {
            throw new InvalidArgumentException("The list \"{$this->name}\" may hold 1 to ".self::LIST_LIMIT.' rows.');
        }
        if ($this->numbering !== null
            && (($types[$this->numbering->group] ?? null) !== ContentFieldType::Number || ($types[$this->numbering->number] ?? null) !== ContentFieldType::Text)) {
            throw new InvalidArgumentException("The numbering of the list \"{$this->name}\" needs a number field for the group and a text field for the number.");
        }
    }
}
