<?php

declare(strict_types=1);

namespace App\Core\Settings;

use Illuminate\Contracts\Validation\Rule;
use Illuminate\Contracts\Validation\ValidationRule;
use InvalidArgumentException;

/**
 * One typed setting inside a group: its type, default value, validation rules and whether
 * it is a secret (stored encrypted, write-only through the API).
 */
final readonly class SettingDefinition
{
    /**
     * @param  list<string|Rule|ValidationRule|\Closure>  $rules  Laravel validation rules; the type rule is added automatically
     */
    public function __construct(
        public SettingType $type,
        public mixed $default = null,
        public array $rules = [],
        public bool $secret = false,
        /** How the admin draws the field (text, textarea, email, tel, url, code, color, media, number, select, switch); null means text or switch by type. */
        public ?string $widget = null,
        /** For a `select` widget: returns the choices, read when the admin asks for the group. */
        public ?\Closure $options = null,
    ) {
        if ($secret && $type !== SettingType::String) {
            throw new InvalidArgumentException('Only string settings can be secrets.');
        }
    }

    /**
     * @param  list<string|Rule|ValidationRule|\Closure>  $rules
     */
    public static function string(?string $default = null, array $rules = [], bool $secret = false, ?string $widget = null): self
    {
        return new self(SettingType::String, $default, $rules, $secret, $widget);
    }

    /**
     * @param  list<string|Rule|ValidationRule|\Closure>  $rules
     */
    public static function integer(?int $default = null, array $rules = [], ?string $widget = null): self
    {
        return new self(SettingType::Integer, $default, $rules, false, $widget);
    }

    /**
     * @param  list<string|Rule|ValidationRule|\Closure>  $rules
     */
    public static function float(?float $default = null, array $rules = []): self
    {
        return new self(SettingType::Float, $default, $rules);
    }

    /**
     * @param  list<string|Rule|ValidationRule|\Closure>  $rules
     */
    public static function boolean(bool $default = false, array $rules = []): self
    {
        return new self(SettingType::Boolean, $default, $rules, false, 'switch');
    }

    /**
     * @param  array<mixed>  $default
     * @param  list<string|Rule|ValidationRule|\Closure>  $rules
     */
    public static function array(array $default = [], array $rules = []): self
    {
        return new self(SettingType::Array, $default, $rules);
    }

    /**
     * A copy drawn as a select with these choices. The closure returns
     * `list<array{value: int|string, label: string}>` and may query the database.
     */
    public function withOptions(\Closure $options): self
    {
        return new self($this->type, $this->default, $this->rules, $this->secret, 'select', $options);
    }

    /**
     * @return list<array{value: int|string, label: string}>|null
     */
    public function options(): ?array
    {
        if ($this->options === null) {
            return null;
        }

        /** @var list<array{value: int|string, label: string}> $options */
        $options = ($this->options)();

        return $options;
    }

    /**
     * Validation rules for a submitted value: the type rule first, then the custom rules.
     *
     * @return list<mixed>
     */
    public function validationRules(): array
    {
        return [$this->type->rule(), ...$this->rules];
    }
}
