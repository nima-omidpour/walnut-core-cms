<?php

declare(strict_types=1);

namespace App\Core\Translation\Support;

/**
 * One text to translate and where its translation goes. Rich text is a list of nodes; plain text
 * a string.
 */
final readonly class TextItem
{
    /**
     * @param  list<string|int>  $path  its place in the merged document
     * @param  string|list<array<string, mixed>>  $value  the source text
     * @param  int|null  $max  the most characters the field may hold
     */
    public function __construct(
        public array $path,
        public string|array $value,
        public ?int $max = null,
        public bool $multiline = false,
    ) {}

    /** The same text with the same limits has the same key, so it is translated once. */
    public function key(): string
    {
        return sha1(json_encode([$this->value, $this->max, $this->multiline], JSON_THROW_ON_ERROR));
    }

    /** What the service is sent. */
    public function text(): string
    {
        return is_array($this->value) ? RichTextMarkup::encode($this->value) : $this->value;
    }

    /**
     * The service's answer as the field stores it, or null when it cannot be used.
     *
     * @return string|list<array<string, mixed>>|null
     */
    public function parse(string $answer): string|array|null
    {
        if (! mb_check_encoding($answer, 'UTF-8')) {
            return null;
        }
        // Control characters are refused by the fields; a tab or a stray return is only a space.
        $answer = str_replace(["\r\n", "\r", "\t"], ["\n", "\n", ' '], $answer);
        $answer = trim((string) preg_replace('/[\x00-\x09\x0B-\x1F\x7F]/', '', $answer));
        if ($answer === '') {
            return null;
        }

        if (is_array($this->value)) {
            return RichTextMarkup::decode($answer, $this->value);
        }
        if (! $this->multiline) {
            $answer = (string) preg_replace('/\s*\n\s*/', ' ', $answer);
        }

        return $answer;
    }

    /**
     * Whether a parsed answer fits the field.
     *
     * @param  string|list<array<string, mixed>>  $value
     */
    public function fits(string|array $value): bool
    {
        return $this->max === null || (is_string($value) ? mb_strlen($value) : RichTextMarkup::length($value)) <= $this->max;
    }
}
