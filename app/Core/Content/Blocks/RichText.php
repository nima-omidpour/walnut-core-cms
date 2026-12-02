<?php

declare(strict_types=1);

namespace App\Core\Content\Blocks;

use Illuminate\Support\HtmlString;

/**
 * Rich text in a block field: the inline part of a Tiptap document, stored as it is.
 *
 *     [
 *       { "type": "text", "text": "سلام ", "marks": [{ "type": "bold" }] },
 *       { "type": "text", "text": "دنیا", "marks": [{ "type": "link", "attrs": { "href": "/about", "target": null } }] },
 *       { "type": "hardBreak" }
 *     ]
 *
 * Only these two node types exist; marks come from {@see RichTextMark} and the field's own
 * allow-list. HTML is built here from escaped text, never taken from the input, so rich text
 * needs no HTML sanitiser.
 */
final class RichText
{
    public const MAX_NODES = 1000;

    /**
     * Checks rich text and returns the stored form (unknown keys refused, empty marks left out).
     * Problems are added under $path; the result is then empty.
     *
     * @return list<array<string, mixed>>
     */
    public static function normalise(mixed $value, Field $field, string $path, BlockErrors $errors): array
    {
        $allowed = array_map(fn (RichTextMark $mark): string => $mark->value, $field->getMarks());

        if (! is_array($value) || ! array_is_list($value) || count($value) > self::MAX_NODES) {
            return self::invalid($path, $errors);
        }

        $nodes = [];
        $length = 0;
        foreach ($value as $node) {
            if (! is_array($node)) {
                return self::invalid($path, $errors);
            }

            if (($node['type'] ?? null) === 'hardBreak' && array_keys($node) === ['type']) {
                $nodes[] = ['type' => 'hardBreak'];
                $length++;

                continue;
            }

            $text = $node['text'] ?? null;
            if (($node['type'] ?? null) !== 'text' || ! is_string($text) || $text === ''
                || array_diff(array_keys($node), ['type', 'text', 'marks']) !== []
                || mb_check_encoding($text, 'UTF-8') === false
                || preg_match('/[\x00-\x08\x0A-\x1F\x7F]/', $text) === 1) {
                return self::invalid($path, $errors);
            }

            $marks = self::marks($node['marks'] ?? [], $allowed, $path, $errors);
            if ($marks === null) {
                return [];
            }

            $nodes[] = $marks === [] ? ['type' => 'text', 'text' => $text] : ['type' => 'text', 'text' => $text, 'marks' => $marks];
            $length += mb_strlen($text);
        }

        $max = $field->getMax();
        if ($max !== null && $length > $max) {
            $errors->add($path, __('This field may not be longer than :max characters.', ['max' => $max]));

            return [];
        }

        return $nodes;
    }

    /**
     * HTML for stored rich text: the text escaped, marks as `strong`, `em`, `u`, `s`, `code`
     * and `a`. A link whose address fails the allow-list is left out (its text stays).
     *
     * @param  array<mixed>  $nodes
     */
    public static function toHtml(array $nodes): HtmlString
    {
        $html = '';
        foreach ($nodes as $node) {
            if (! is_array($node)) {
                continue;
            }
            if (($node['type'] ?? null) === 'hardBreak') {
                $html .= '<br>';

                continue;
            }
            if (($node['type'] ?? null) !== 'text' || ! is_string($node['text'] ?? null)) {
                continue;
            }

            $html .= self::wrap(e($node['text']), is_array($node['marks'] ?? null) ? $node['marks'] : []);
        }

        return new HtmlString($html);
    }

    /**
     * The text without formatting (a hard break becomes a line break).
     *
     * @param  array<mixed>  $nodes
     */
    public static function plainText(array $nodes): string
    {
        $text = '';
        foreach ($nodes as $node) {
            if (is_array($node) && ($node['type'] ?? null) === 'hardBreak') {
                $text .= "\n";
            } elseif (is_array($node) && is_string($node['text'] ?? null)) {
                $text .= $node['text'];
            }
        }

        return $text;
    }

    /**
     * @param  list<string>  $allowed
     * @return list<array<string, mixed>>|null null when invalid (the problem is recorded)
     */
    private static function marks(mixed $marks, array $allowed, string $path, BlockErrors $errors): ?array
    {
        if (! is_array($marks) || ! array_is_list($marks)) {
            self::invalid($path, $errors);

            return null;
        }

        $result = [];
        $seen = [];
        foreach ($marks as $mark) {
            $type = is_array($mark) ? ($mark['type'] ?? null) : null;
            if (! is_array($mark) || ! is_string($type) || ! in_array($type, $allowed, true) || isset($seen[$type])
                || array_diff(array_keys($mark), ['type', 'attrs']) !== []) {
                self::invalid($path, $errors);

                return null;
            }
            $seen[$type] = true;

            if ($type !== RichTextMark::Link->value) {
                if (($mark['attrs'] ?? []) !== []) {
                    self::invalid($path, $errors);

                    return null;
                }
                $result[] = ['type' => $type];

                continue;
            }

            $attrs = $mark['attrs'] ?? null;
            $href = is_array($attrs) ? ($attrs['href'] ?? null) : null;
            $target = is_array($attrs) ? ($attrs['target'] ?? null) : null;
            if (! is_array($attrs) || array_diff(array_keys($attrs), ['href', 'target']) !== [] || ! in_array($target, [null, '_blank'], true)) {
                self::invalid($path, $errors);

                return null;
            }
            if (! is_string($href) || ! SafeUrl::isAllowed($href)) {
                $errors->add($path, __('This link is not allowed. Use an http(s), mailto: or tel: link, or a path on this site.'));

                return null;
            }

            $result[] = ['type' => $type, 'attrs' => ['href' => $href, 'target' => $target]];
        }

        return $result;
    }

    /**
     * @param  array<mixed>  $marks
     */
    private static function wrap(string $html, array $marks): string
    {
        $present = [];
        foreach ($marks as $mark) {
            $type = is_array($mark) && is_string($mark['type'] ?? null) ? RichTextMark::tryFrom($mark['type']) : null;
            if ($type !== null) {
                $present[$type->value] = true;
            }
        }

        // A fixed nesting order, so the same marks always give the same HTML; the link is outside.
        foreach ([RichTextMark::Code, RichTextMark::Strike, RichTextMark::Underline, RichTextMark::Italic, RichTextMark::Bold] as $mark) {
            if (isset($present[$mark->value])) {
                $html = '<'.$mark->tag().'>'.$html.'</'.$mark->tag().'>';
            }
        }

        return isset($present[RichTextMark::Link->value]) ? self::link($html, $marks) : $html;
    }

    /**
     * @param  array<mixed>  $marks
     */
    private static function link(string $html, array $marks): string
    {
        foreach ($marks as $mark) {
            if (! is_array($mark) || ($mark['type'] ?? null) !== RichTextMark::Link->value || ! is_array($mark['attrs'] ?? null)) {
                continue;
            }
            $href = $mark['attrs']['href'] ?? null;
            if (! is_string($href) || ! SafeUrl::isAllowed($href)) {
                return $html;
            }
            $newTab = ($mark['attrs']['target'] ?? null) === '_blank' ? ' target="_blank" rel="noopener noreferrer"' : '';

            return '<a href="'.e($href).'"'.$newTab.'>'.$html.'</a>';
        }

        return $html;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function invalid(string $path, BlockErrors $errors): array
    {
        $errors->add($path, __('The formatted text is not valid.'));

        return [];
    }
}
