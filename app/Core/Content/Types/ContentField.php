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

    /**
     * @param  array<string, string>  $options  select: stored value => label
     * @param  int|float|null  $min  number: smallest value; text and textarea: shortest length
     * @param  int|float|null  $max  number: largest value; text and textarea: longest length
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
    }

    public static function text(string $name, string $label, bool $required = false, ?int $max = null, ?string $help = null): self
    {
        return new self($name, ContentFieldType::Text, $label, $required, $help, max: $max ?? self::TEXT_MAX);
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
}
