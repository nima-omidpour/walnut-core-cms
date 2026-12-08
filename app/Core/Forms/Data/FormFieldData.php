<?php

declare(strict_types=1);

namespace App\Core\Forms\Data;

use App\Core\Forms\Enums\FormFieldType;
use App\Core\Forms\Enums\FormFieldWidth;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One field of a form: what is asked and what is accepted. Forms built in the admin store these;
 * modules declare them in code:
 *
 *     new FormFieldData('phone', FormFieldType::Tel, __('Mobile number'), required: true)
 */
#[TypeScript]
final class FormFieldData extends Data
{
    public const NAME_PATTERN = '/^[a-z][a-z0-9_]{0,49}$/';

    /** Attachments a form may ask for; each also has to pass the media library's checks. */
    public const FILE_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'doc', 'docx', 'xls', 'xlsx'];

    public const DEFAULT_FILE_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png'];

    public const DEFAULT_FILE_MB = 5;

    public const MAX_FILE_MB = 20;

    /**
     * @param  list<FormOptionData>  $options  for select and radio
     * @param  list<string>  $extensions  for file
     */
    public function __construct(
        /** The input's name. Lower-case; never starts with an underscore (the endpoint's own). */
        public string $name,
        public FormFieldType $type,
        public string $label,
        public bool $required = false,
        public ?string $placeholder = null,
        public ?string $help = null,
        public FormFieldWidth $width = FormFieldWidth::Full,
        public array $options = [],
        public ?int $max_length = null,
        public array $extensions = [],
        public ?int $max_size_mb = null,
        public ?FormConditionData $only_when = null,
    ) {}

    /**
     * Reads a stored or validated field.
     *
     * @param  array<string, mixed>  $field
     */
    public static function fromStored(array $field): self
    {
        $options = [];
        foreach (is_array($field['options'] ?? null) ? $field['options'] : [] as $option) {
            if (is_array($option) && is_string($option['value'] ?? null) && is_string($option['label'] ?? null)) {
                $options[] = new FormOptionData($option['value'], $option['label']);
            }
        }

        $when = $field['only_when'] ?? null;

        return new self(
            name: (string) ($field['name'] ?? ''),
            type: FormFieldType::tryFrom((string) ($field['type'] ?? '')) ?? FormFieldType::Text,
            label: (string) ($field['label'] ?? ''),
            required: (bool) ($field['required'] ?? false),
            placeholder: is_string($field['placeholder'] ?? null) ? $field['placeholder'] : null,
            help: is_string($field['help'] ?? null) ? $field['help'] : null,
            width: FormFieldWidth::tryFrom((string) ($field['width'] ?? '')) ?? FormFieldWidth::Full,
            options: $options,
            max_length: is_numeric($field['max_length'] ?? null) ? (int) $field['max_length'] : null,
            extensions: array_values(array_filter(is_array($field['extensions'] ?? null) ? $field['extensions'] : [], 'is_string')),
            max_size_mb: is_numeric($field['max_size_mb'] ?? null) ? (int) $field['max_size_mb'] : null,
            only_when: is_array($when) && is_string($when['field'] ?? null) && is_string($when['value'] ?? null)
                ? new FormConditionData($when['field'], $when['value'])
                : null,
        );
    }

    /** The most characters a typed value may have. */
    public function maxLength(): int
    {
        return $this->max_length ?? ($this->type === FormFieldType::Textarea ? 5000 : 255);
    }

    /** @return list<string> */
    public function fileExtensions(): array
    {
        $chosen = array_values(array_intersect($this->extensions, self::FILE_EXTENSIONS));

        return $chosen === [] ? self::DEFAULT_FILE_EXTENSIONS : $chosen;
    }

    public function optionLabel(string $value): ?string
    {
        foreach ($this->options as $option) {
            if ($option->value === $value) {
                return $option->label;
            }
        }

        return null;
    }
}
