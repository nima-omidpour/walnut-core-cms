<?php

declare(strict_types=1);

namespace App\Core\Translation\Support;

use App\Core\Content\Blocks\BlockFieldType;
use App\Core\Content\Blocks\BlockRegistry;
use App\Core\Content\Blocks\Field;
use App\Core\Content\Blocks\RichText;
use App\Core\Content\Types\ContentField;
use App\Core\Content\Types\ContentFieldType;
use App\Core\Content\Types\ContentType;
use App\Core\I18n\Digits;
use App\Core\I18n\Locale;
use App\Models\User;

/**
 * One merge of {@see TranslationMerger}; used once. In the methods below `$s` is the source now,
 * `$p` the source before and `$t` the translation. `$known` is false for something new in the
 * source, which has no `$p` and `$t`.
 *
 * @phpstan-import-type Document from EntryDocument
 */
final class MergeRun
{
    private const TITLE_MAX = 255;

    private const EXCERPT_MAX = 1000;

    private const SEO_TITLE_MAX = 190;

    private const SEO_DESCRIPTION_MAX = 500;

    /** @var list<TextItem> */
    private array $texts = [];

    /** @var array<string, array<string, mixed>> blocks of the source now, by id */
    private array $sourceBlocks = [];

    /** @var array<string, array<string, mixed>> blocks of the source before, by id */
    private array $previousBlocks = [];

    /** @var array<string, array<string, mixed>> blocks of the translation, by id */
    private array $targetBlocks = [];

    private readonly LocalizedLink $links;

    /**
     * @param  bool  $translate  false: only copy values, touch no text and no block
     */
    public function __construct(
        private readonly BlockRegistry $registry,
        private readonly Locale $locale,
        private readonly bool $translate,
        private readonly bool $first,
        private readonly ?User $actor,
    ) {
        $this->links = new LocalizedLink;
    }

    /**
     * @param  Document  $s
     * @param  Document  $p
     * @param  Document  $t
     */
    public function merge(ContentType $type, array $s, array $p, array $t): MergePlan
    {
        $this->sourceBlocks = self::byId($s['content']);
        $this->previousBlocks = self::byId($p['content']);
        $this->targetBlocks = self::byId($t['content']);

        $document = [
            'title' => (string) $this->text(['title'], $s['title'], $p['title'], $t['title'], true, self::TITLE_MAX),
            'excerpt' => $this->text(['excerpt'], $s['excerpt'], $p['excerpt'], $t['excerpt'], true, self::EXCERPT_MAX, true),
            'content' => $this->blocks(['content'], $s['content'], $p['content'], $t['content']),
            'fields' => $this->fields($type, $s['fields'], $p['fields'], $t['fields']),
            'terms' => $s['terms'] === $p['terms'] ? $t['terms'] : $s['terms'],
            'seo' => [
                'title' => $this->text(['seo', 'title'], $s['seo']['title'], $p['seo']['title'], $t['seo']['title'], true, self::SEO_TITLE_MAX),
                'description' => $this->text(['seo', 'description'], $s['seo']['description'], $p['seo']['description'], $t['seo']['description'], true, self::SEO_DESCRIPTION_MAX),
                'og_image_id' => $s['seo']['og_image_id'] === $p['seo']['og_image_id'] ? $t['seo']['og_image_id'] : $s['seo']['og_image_id'],
            ],
        ];

        return new MergePlan($document, $this->texts, $this->texts !== [] || $document != $t);
    }

    /**
     * The content type's own fields and the featured image.
     *
     * @param  array<string, mixed>  $s
     * @param  array<string, mixed>  $p
     * @param  array<string, mixed>  $t
     * @return array<string, mixed>
     */
    private function fields(ContentType $type, array $s, array $p, array $t): array
    {
        $result = $t;
        $result['featured_image'] = $this->value($s['featured_image'] ?? null, $p['featured_image'] ?? null, $t['featured_image'] ?? null, true);

        foreach ($type->fields as $field) {
            [$now, $before, $mine] = [$s[$field->name] ?? null, $p[$field->name] ?? null, $t[$field->name] ?? null];
            $result[$field->name] = $field->type === ContentFieldType::List
                ? $this->rows(['fields', $field->name], $field, self::list($now), self::list($before), self::list($mine))
                : $this->field(['fields', $field->name], $field, $now, $before, $mine, true);
        }

        return array_filter($result, fn (mixed $value): bool => $value !== null);
    }

    /**
     * @param  list<string|int>  $path
     */
    private function field(array $path, ContentField $field, mixed $s, mixed $p, mixed $t, bool $known): mixed
    {
        return in_array($field->type, [ContentFieldType::Text, ContentFieldType::Textarea], true)
            ? $this->text($path, self::string($s), self::string($p), self::string($t), $known, $field->max === null ? null : (int) $field->max, $field->type === ContentFieldType::Textarea)
            : $this->value($s, $p, $t, $known);
    }

    /**
     * The rows of a list field, matched by id and in the source's order. A row only the
     * translation has stays, at the end; one the translator removed is not brought back. When
     * only values are copied, a new row whose texts need translating waits for them.
     *
     * @param  list<string|int>  $path
     * @param  array<mixed>  $s
     * @param  array<mixed>  $p
     * @param  array<mixed>  $t
     * @return list<array<string, mixed>>|null
     */
    private function rows(array $path, ContentField $list, array $s, array $p, array $t): ?array
    {
        if ($s == $p && ! $this->first) {
            return $t === [] ? null : array_values($t);
        }

        [$before, $mine] = [self::byId($p), self::byId($t)];
        $result = [];
        $seen = [];
        foreach ($s as $row) {
            $id = self::id($row);
            $seen[$id] = true;
            $known = isset($before[$id], $mine[$id]);
            if (isset($before[$id]) && ! isset($mine[$id])) {
                continue;
            }
            if (! $known && ! $this->translate && ! isset($mine[$id]) && $this->hasWords($list, self::list($row))) {
                continue;
            }

            $merged = [ContentField::ROW_ID => $id];
            foreach ($list->fields as $field) {
                $name = $field->name;
                $value = $this->field([...$path, count($result), $name], $field, $row[$name] ?? null, $before[$id][$name] ?? null, $mine[$id][$name] ?? null, $known);
                if ($value !== null) {
                    $merged[$name] = $value;
                }
            }
            $result[] = $merged;
        }

        foreach ($mine as $id => $row) {
            if (! isset($seen[$id]) && ! isset($before[$id])) {
                $result[] = $row;
            }
        }

        return $result === [] ? null : $result;
    }

    /**
     * Whether a row holds text to translate.
     *
     * @param  array<mixed>  $row
     */
    private function hasWords(ContentField $list, array $row): bool
    {
        foreach ($list->fields as $field) {
            if (in_array($field->type, [ContentFieldType::Text, ContentFieldType::Textarea], true) && $this->translatable((string) self::string($row[$field->name] ?? null))) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<string|int>  $path
     * @param  array<mixed>  $s
     * @param  array<mixed>  $p
     * @param  array<mixed>  $t
     * @return list<mixed>
     */
    private function blocks(array $path, array $s, array $p, array $t): array
    {
        $result = [];
        foreach ($this->pairs($s, $p, $t) as [$now, $mine]) {
            $block = $now === null ? $mine : $this->block([...$path, count($result)], $now, $mine);
            if ($block !== null) {
                $result[] = $block;
            }
        }

        return $result;
    }

    /**
     * Which blocks the result has, in order. While the source keeps its blocks the translation
     * keeps its own order; otherwise the source's order is followed. A block only the translation
     * has stays after the one it followed; one the translator removed is not brought back.
     *
     * @param  array<mixed>  $s
     * @param  array<mixed>  $p
     * @param  array<mixed>  $t
     * @return list<array{array<string, mixed>|null, array<string, mixed>|null}> source block, translated block
     */
    private function pairs(array $s, array $p, array $t): array
    {
        $ids = fn (array $blocks): array => array_map(self::id(...), array_values($blocks));

        if (! $this->translate || $ids($s) === $ids($p)) {
            return array_map(fn (mixed $block): array => [$this->sourceBlocks[self::id($block)] ?? null, $block], array_values($t));
        }

        $pairs = [];
        foreach ($s as $block) {
            $mine = $this->targetBlocks[self::id($block)] ?? null;
            if ($mine !== null || ! isset($this->previousBlocks[self::id($block)])) {
                $pairs[] = [$block, $mine];
            }
        }

        $after = null;
        foreach ($t as $block) {
            $id = self::id($block);
            if (! isset($this->sourceBlocks[$id]) && ! isset($this->previousBlocks[$id])) {
                $at = 0;
                foreach ($pairs as $index => [$now, $mine]) {
                    if ($after !== null && self::id($now ?? $mine) === $after) {
                        $at = $index + 1;
                    }
                }
                array_splice($pairs, $at, 0, [[null, $block]]);
            }
            $after = $id;
        }

        return $pairs;
    }

    /**
     * @param  list<string|int>  $path
     * @param  array<string, mixed>  $s
     * @param  array<string, mixed>|null  $t
     * @return array<string, mixed>|null null leaves the block out
     */
    private function block(array $path, array $s, ?array $t): ?array
    {
        $p = $this->previousBlocks[self::id($s)] ?? null;
        $type = is_string($s['type'] ?? null) ? $this->registry->find($s['type']) : null;

        if ($t !== null && ($t['type'] ?? null) !== ($s['type'] ?? null)) {
            if (! $this->translate) {
                return $t;
            }
            $t = $p = null;
        }

        // A block of a switched-off module is opaque: taken as a whole when it is new or changed.
        if ($type === null) {
            return $t !== null && (! $this->translate || $p == $s) ? $t : $s;
        }

        // So is a restricted one (HTML): its code is never translated, and only someone who may
        // write such a block brings a change over.
        $permission = $type->permission();
        if ($permission !== null) {
            $changed = $p === null || ($p['attrs'] ?? null) != ($s['attrs'] ?? null);

            return ! $changed || ! $this->translate || ($this->actor !== null && ! $this->actor->checkPermissionTo($permission)) ? $t : $s;
        }

        $known = $t !== null && $p !== null;
        $block = $s;
        $block['attrs'] = $this->object([...$path, 'attrs'], $type->fields(), self::list($s['attrs'] ?? null), self::list($p['attrs'] ?? null), self::list($t['attrs'] ?? null), $known);

        if (is_array($s['children'] ?? null)) {
            $block['children'] = $this->blocks([...$path, 'children'], $s['children'], self::list($p['children'] ?? null), self::list($t['children'] ?? null));
        }

        return $block;
    }

    /**
     * Block attributes or a list item.
     *
     * @param  list<string|int>  $path
     * @param  list<Field>  $fields
     * @param  array<mixed>  $s
     * @param  array<mixed>  $p
     * @param  array<mixed>  $t
     * @return array<string, mixed>
     */
    private function object(array $path, array $fields, array $s, array $p, array $t, bool $known): array
    {
        $result = [];
        foreach ($fields as $field) {
            $name = $field->name;
            if (! array_key_exists($name, $s) && ! array_key_exists($name, $t)) {
                continue;
            }
            [$now, $before, $mine] = [$s[$name] ?? null, $p[$name] ?? null, $t[$name] ?? null];
            $at = [...$path, $name];

            $result[$name] = match (true) {
                self::isText($field) => $this->text($at, self::string($now), self::string($before), self::string($mine), $known, $field->getMax(), $field->type === BlockFieldType::Text),
                $field->type === BlockFieldType::RichText => $this->rich($at, self::list($now), self::list($before), self::list($mine), $known, $field->getMax()),
                $field->type === BlockFieldType::List => $this->items($at, $field, self::list($now), self::list($before), self::list($mine), $known),
                $field->type === BlockFieldType::Url => $this->link($now, $before, $mine, $known),
                default => $this->value($now, $before, $mine, $known),
            };
        }

        return $result;
    }

    /**
     * List items have no ids: an item is recognised by its content, then by its place.
     *
     * @param  list<string|int>  $path
     * @param  array<mixed>  $s
     * @param  array<mixed>  $p
     * @param  array<mixed>  $t
     * @return list<mixed>
     */
    private function items(array $path, Field $field, array $s, array $p, array $t, bool $known): array
    {
        [$s, $p, $t] = [array_values($s), array_values($p), array_values($t)];
        $aligned = $known && count($p) === count($t);
        $fields = $field->getFields();

        if (! $this->translate) {
            if (! $aligned || count($s) !== count($p)) {
                return $t;
            }
            // Items whose texts changed may have moved: their numbers wait for the translation too.
            foreach ($s as $index => $item) {
                if (self::sameTexts($fields, self::list($item), self::list($p[$index]))) {
                    $t[$index] = $this->object([...$path, $index], $fields, self::list($item), self::list($p[$index]), self::list($t[$index]), true);
                }
            }

            return $t;
        }

        if (! $aligned && $known && $s == $p) {
            return $t;
        }

        $matches = $aligned ? self::matches($s, $p) : [];
        $result = [];
        foreach ($s as $index => $item) {
            $from = $matches[$index] ?? null;
            $result[] = $this->object(
                [...$path, $index],
                $fields,
                self::list($item),
                $from === null ? [] : self::list($p[$from]),
                $from === null ? [] : self::list($t[$from]),
                $from !== null,
            );
        }

        return $result;
    }

    /**
     * @param  list<mixed>  $s
     * @param  list<mixed>  $p
     * @return array<int, int> index in the source now => index in the source before
     */
    private static function matches(array $s, array $p): array
    {
        $free = $p;
        $matches = [];
        foreach ($s as $index => $item) {
            foreach ($free as $candidate => $before) {
                if ($before == $item) {
                    $matches[$index] = $candidate;
                    unset($free[$candidate]);

                    break;
                }
            }
        }
        foreach (array_keys($s) as $index) {
            if (! isset($matches[$index]) && isset($free[$index])) {
                $matches[$index] = $index;
                unset($free[$index]);
            }
        }

        return $matches;
    }

    /**
     * @param  list<string|int>  $path
     */
    private function text(array $path, ?string $s, ?string $p, ?string $t, bool $known, ?int $max = null, bool $multiline = false): ?string
    {
        if ($this->keeps((string) $s, (string) $p, (string) $t, $known)) {
            return $t;
        }
        if (! $this->translatable((string) $s)) {
            return $s === null ? null : $this->digits($s);
        }
        if (! $this->translate) {
            return $t;
        }
        $this->texts[] = new TextItem($path, (string) $s, $max, $multiline);

        return $s;
    }

    /**
     * @param  list<string|int>  $path
     * @param  array<mixed>  $s
     * @param  array<mixed>  $p
     * @param  array<mixed>  $t
     * @return array<mixed>
     */
    private function rich(array $path, array $s, array $p, array $t, bool $known, ?int $max): array
    {
        if ($this->keeps($s, $p, $t, $known)) {
            return $t;
        }

        $translatable = $this->translatable(RichText::plainText($s));
        if ($translatable && ! $this->translate) {
            return $t;
        }

        /** @var list<array<string, mixed>> $nodes */
        $nodes = [];
        foreach ($s as $node) {
            $node = self::list($node);
            if (! $translatable && is_string($node['text'] ?? null)) {
                $node['text'] = $this->digits($node['text']);
            }
            foreach (self::list($node['marks'] ?? null) as $index => $mark) {
                if (is_string($mark['attrs']['href'] ?? null)) {
                    $node['marks'][$index]['attrs']['href'] = $this->links->to($mark['attrs']['href'], $this->locale);
                }
            }
            $nodes[] = $node;
        }
        if ($translatable) {
            $this->texts[] = new TextItem($path, $nodes, $max);
        }

        return $nodes;
    }

    /** The translation's text stays: the source did not change, and it is not still in the source's words. */
    private function keeps(mixed $s, mixed $p, mixed $t, bool $known): bool
    {
        return $known && $s == $p && ! ($this->first && $t == $p);
    }

    private function value(mixed $s, mixed $p, mixed $t, bool $known): mixed
    {
        return $known && $s === $p ? $t : $s;
    }

    private function link(mixed $s, mixed $p, mixed $t, bool $known): mixed
    {
        if ($this->keeps($s, $p, $t, $known)) {
            return $t;
        }

        return is_string($s) ? $this->links->to($s, $this->locale) : $s;
    }

    /** Whether the text has words of the main language; "12 / 5" and "Golden Tower" are taken as they are. */
    private function translatable(string $text): bool
    {
        $script = Locale::default()->isRtl() ? 'Arabic' : 'Latin';

        return preg_match('/(?=\p{L})\p{'.$script.'}/u', $text) === 1;
    }

    private function digits(string $text): string
    {
        return $this->locale === Locale::Fa ? $text : Digits::toLatin($text);
    }

    /** Text the visitor reads. A text with a pattern is a code of some kind (a colour, coordinates). */
    private static function isText(Field $field): bool
    {
        return in_array($field->type, [BlockFieldType::String, BlockFieldType::Text], true) && $field->getPattern() === null;
    }

    /**
     * @param  list<Field>  $fields
     * @param  array<mixed>  $a
     * @param  array<mixed>  $b
     */
    private static function sameTexts(array $fields, array $a, array $b): bool
    {
        foreach ($fields as $field) {
            $text = self::isText($field) || in_array($field->type, [BlockFieldType::RichText, BlockFieldType::List], true);
            if ($text && ($a[$field->name] ?? null) != ($b[$field->name] ?? null)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<mixed>  $blocks
     * @return array<string, array<string, mixed>>
     */
    private static function byId(array $blocks): array
    {
        $found = [];
        foreach ($blocks as $block) {
            if (is_array($block)) {
                $found[self::id($block)] = $block;
                $found += self::byId(self::list($block['children'] ?? null));
            }
        }

        return $found;
    }

    private static function id(mixed $block): string
    {
        return is_array($block) && is_string($block['id'] ?? null) ? $block['id'] : '';
    }

    private static function string(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }

    /**
     * @return array<mixed>
     */
    private static function list(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }
}
