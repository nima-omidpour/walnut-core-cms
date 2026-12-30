<?php

declare(strict_types=1);

namespace App\Core\Content\Support;

use App\Core\Content\Blocks\BlockFieldType;
use App\Core\Content\Blocks\BlockRegistry;
use App\Core\Content\Blocks\Field;
use App\Core\Content\Blocks\RichText;
use App\Core\Content\Models\Entry;
use App\Core\Content\Types\ContentField;
use App\Core\Content\Types\ContentFieldType;

/**
 * Collects what a visitor can read of an entry (task 3.5): title, summary, the text fields of
 * its content type and the text of its blocks, reusable blocks included. Which block attributes
 * are text comes from the block type's fields, so links, ids and settings are left out.
 *
 * A reusable block is read once, however often the entry shows it, and collecting stops at
 * {@see MAX_BYTES}: far more than IndexEntry keeps.
 */
final class EntrySearchText
{
    private const MAX_BYTES = 1_000_000;

    /** @var array<int, true> reusable blocks already read for this entry */
    private array $seen = [];

    private int $bytes = 0;

    public function __construct(
        private readonly BlockRegistry $blocks,
        private readonly ReusableBlocks $library,
    ) {}

    public function for(Entry $entry): string
    {
        $this->seen = [];
        $this->bytes = 0;
        $parts = [$entry->title, (string) $entry->excerpt];

        $this->fields($entry->contentType()->fields, $entry->fields ?? [], $parts);

        $this->collect($entry->content ?? [], $parts, inReusable: false);

        return implode("\n", array_filter($parts, fn (string $part): bool => $part !== ''));
    }

    /**
     * The text fields of a content type, those in the rows of its lists included.
     *
     * @param  list<ContentField>  $fields
     * @param  array<mixed>  $values
     * @param  list<string>  $parts
     */
    private function fields(array $fields, array $values, array &$parts): void
    {
        foreach ($fields as $field) {
            $value = $values[$field->name] ?? null;
            if (is_string($value) && in_array($field->type, [ContentFieldType::Text, ContentFieldType::Textarea], true)) {
                $this->add($value, $parts);
            } elseif (is_array($value) && $field->type === ContentFieldType::List) {
                foreach ($value as $row) {
                    if (is_array($row)) {
                        $this->fields($field->fields, $row, $parts);
                    }
                }
            }
        }
    }

    /**
     * @param  array<mixed>  $blocks
     * @param  list<string>  $parts
     */
    private function collect(array $blocks, array &$parts, bool $inReusable): void
    {
        foreach ($blocks as $block) {
            if ($this->bytes > self::MAX_BYTES) {
                return;
            }
            if (! is_array($block) || ! is_string($block['type'] ?? null)) {
                continue;
            }

            $attrs = is_array($block['attrs'] ?? null) ? $block['attrs'] : [];

            if ($block['type'] === 'reusable') {
                $ref = $attrs['ref'] ?? null;
                if (! $inReusable && is_int($ref) && ! isset($this->seen[$ref])) {
                    $this->seen[$ref] = true;
                    $this->collect($this->library->content($ref) ?? [], $parts, inReusable: true);
                }

                continue;
            }

            $type = $this->blocks->find($block['type']);
            if ($type !== null) {
                $this->values($type->fields(), $attrs, $parts);
            }

            if (is_array($block['children'] ?? null)) {
                $this->collect($block['children'], $parts, $inReusable);
            }
        }
    }

    /** @param  list<string>  $parts */
    private function add(string $text, array &$parts): void
    {
        $parts[] = $text;
        $this->bytes += strlen($text);
    }

    /**
     * @param  list<Field>  $fields
     * @param  array<mixed>  $values
     * @param  list<string>  $parts
     */
    private function values(array $fields, array $values, array &$parts): void
    {
        foreach ($fields as $field) {
            $value = $values[$field->name] ?? null;

            if (is_string($value) && in_array($field->type, [BlockFieldType::String, BlockFieldType::Text], true)) {
                // The HTML block holds markup: tags become spaces so words stay apart.
                $this->add(html_entity_decode(strip_tags(str_replace('<', ' <', $value)), ENT_QUOTES | ENT_HTML5, 'UTF-8'), $parts);
            } elseif (is_array($value) && $field->type === BlockFieldType::RichText) {
                $this->add(RichText::plainText(array_values($value)), $parts);
            } elseif (is_array($value) && $field->type === BlockFieldType::List) {
                foreach ($value as $item) {
                    if (is_array($item)) {
                        $this->values($field->getFields(), $item, $parts);
                    }
                }
            }
        }
    }
}
