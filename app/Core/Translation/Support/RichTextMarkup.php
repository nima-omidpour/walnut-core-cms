<?php

declare(strict_types=1);

namespace App\Core\Translation\Support;

/**
 * Rich text (see Content\Blocks\RichText) as a line of text with numbered tags, for translating:
 * `<1>سلام</1> دنیا<br/>`. The number is the node's place, so its marks (bold, a link) come back
 * from the original and never from the service. The words between the tags may change places.
 */
final class RichTextMarkup
{
    /**
     * @param  array<mixed>  $nodes
     */
    public static function encode(array $nodes): string
    {
        $text = '';
        foreach (array_values($nodes) as $index => $node) {
            if (! is_array($node)) {
                continue;
            }
            if (($node['type'] ?? null) === 'hardBreak') {
                $text .= '<br/>';

                continue;
            }
            $part = self::escape(is_string($node['text'] ?? null) ? $node['text'] : '');
            $text .= ($node['marks'] ?? []) === [] ? $part : '<'.($index + 1).'>'.$part.'</'.($index + 1).'>';
        }

        return $text;
    }

    /**
     * The nodes of a translated text, or null when a tag is missing, repeated, nested or unknown.
     *
     * @param  array<mixed>  $original
     * @return list<array<string, mixed>>|null
     */
    public static function decode(string $text, array $original): ?array
    {
        $original = array_values($original);
        $expected = [];
        foreach ($original as $index => $node) {
            if (is_array($node) && ($node['marks'] ?? []) !== []) {
                $expected[$index + 1] = $node['marks'];
            }
        }

        $text = str_replace("\n", ' ', $text);
        $parts = preg_split('#(<\d+>[^<]*</\d+>|<br\s*/?>)#iu', $text, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        if ($parts === false) {
            return null;
        }

        $nodes = [];
        foreach ($parts as $part) {
            if (preg_match('#^<br\s*/?>$#i', $part) === 1) {
                $nodes[] = ['type' => 'hardBreak'];

                continue;
            }
            $marks = [];
            if (preg_match('#^<(\d+)>([^<]*)</(\d+)>$#u', $part, $found) === 1) {
                $number = (int) $found[1];
                if ($found[1] !== $found[3] || ! isset($expected[$number])) {
                    return null;
                }
                $marks = $expected[$number];
                unset($expected[$number]);
                $part = $found[2];
            } elseif (str_contains($part, '<')) {
                return null;
            }

            $part = self::unescape($part);
            if ($part !== '') {
                $nodes[] = $marks === [] ? ['type' => 'text', 'text' => $part] : ['type' => 'text', 'text' => $part, 'marks' => $marks];
            }
        }

        return $expected === [] && $nodes !== [] ? $nodes : null;
    }

    /**
     * Characters, counted as the field counts them (a line break is one).
     *
     * @param  array<mixed>  $nodes
     */
    public static function length(array $nodes): int
    {
        $length = 0;
        foreach ($nodes as $node) {
            $length += is_array($node) && is_string($node['text'] ?? null) ? mb_strlen($node['text']) : 1;
        }

        return $length;
    }

    private static function escape(string $text): string
    {
        return str_replace(['&', '<', '>'], ['&amp;', '&lt;', '&gt;'], $text);
    }

    private static function unescape(string $text): string
    {
        return str_replace(['&lt;', '&gt;', '&amp;'], ['<', '>', '&'], $text);
    }
}
