<?php

declare(strict_types=1);

namespace App\Core\Translation\Support;

use App\Core\I18n\Digits;
use App\Core\I18n\Locale;
use App\Core\Translation\Contracts\Translator;
use App\Core\Translation\Enums\TranslationError;
use App\Core\Translation\Exceptions\TranslationFailed;
use Illuminate\Contracts\Cache\Repository as Cache;

/**
 * Translates a list of texts in batches and remembers each one for a week, so a job that runs out
 * of time goes on where it stopped and a text is paid for once.
 */
final class TextTranslator
{
    private const BATCH_CHARACTERS = 2500;

    private const BATCH_TEXTS = 30;

    private const SMALL_BATCH_TEXTS = 5;

    private const REMEMBER_DAYS = 7;

    public function __construct(
        private readonly Translator $translator,
        private readonly TranslationConfig $config,
        private readonly Cache $cache,
    ) {}

    /**
     * @param  list<TextItem>  $texts
     * @param  float  $deadline  microtime after which no new request is started
     * @return array<string, string|list<array<string, mixed>>>|null by TextItem::key(); null when time ran out
     *
     * @throws TranslationFailed
     */
    public function translate(array $texts, Locale $to, float $deadline): ?array
    {
        $done = [];
        $waiting = [];
        foreach ($texts as $text) {
            $remembered = $this->cache->get($this->cacheKey($text, $to));
            if (is_string($remembered) || is_array($remembered)) {
                /** @var string|list<array<string, mixed>> $remembered */
                $done[$text->key()] = $remembered;
            } else {
                $waiting[$text->key()] = $text;
            }
        }

        // First in large batches. What came back missing or damaged is asked again in small ones,
        // and a formatted text that fails twice is then translated piece by piece.
        foreach ([self::BATCH_TEXTS, self::SMALL_BATCH_TEXTS] as $size) {
            foreach ($this->batches($waiting, $size) as $batch) {
                if (microtime(true) >= $deadline) {
                    return null;
                }
                foreach ($this->batch($batch, $to, last: $size === self::SMALL_BATCH_TEXTS) as $key => $value) {
                    $this->remember($waiting[$key], $to, $value);
                    $done[$key] = $value;
                    unset($waiting[$key]);
                }
            }
        }

        foreach ($waiting as $key => $text) {
            if (microtime(true) >= $deadline) {
                return null;
            }
            $value = is_array($text->value) ? $this->pieces($text->value, $to) : null;
            if ($value === null || ! $text->fits($value)) {
                throw new TranslationFailed(TranslationError::Answer);
            }
            $this->remember($text, $to, $value);
            $done[$key] = $value;
        }

        return $done;
    }

    /**
     * @param  array<string, TextItem>  $texts
     * @return array<string, string|list<array<string, mixed>>> the usable translations
     */
    private function batch(array $texts, Locale $to, bool $last): array
    {
        $answers = $this->translator->translate(array_map(fn (TextItem $text): array => [
            'text' => $text->text(),
            // Only worth mentioning when a longer translation could reach it.
            'max' => $text->max !== null && $text->max < mb_strlen($text->text()) * 3 ? $text->max : null,
        ], $texts), Locale::default(), $to);

        $usable = [];
        foreach ($texts as $key => $text) {
            $value = isset($answers[$key]) ? $text->parse($to === Locale::Fa ? $answers[$key] : Digits::toLatin($answers[$key])) : null;
            // Asked twice and still too long: shortened at a word. Someone checks it before it is public.
            if ($last && is_string($value) && $text->max !== null && ! $text->fits($value)) {
                $value = self::shorten($value, $text->max);
            }
            if ($value !== null && $text->fits($value)) {
                $usable[$key] = $value;
            }
        }

        return $usable;
    }

    /**
     * Each node's words on their own, so the formatting cannot be lost.
     *
     * @param  list<array<string, mixed>>  $nodes
     * @return list<array<string, mixed>>|null
     */
    private function pieces(array $nodes, Locale $to): ?array
    {
        $texts = [];
        foreach ($nodes as $index => $node) {
            if (is_string($node['text'] ?? null) && preg_match('/\p{L}/u', $node['text']) === 1) {
                $texts[$index] = ['text' => trim($node['text']), 'max' => null];
            }
        }
        $answers = $this->translator->translate($texts, Locale::default(), $to);

        foreach ($texts as $index => $text) {
            $answer = (new TextItem([], $text['text']))->parse($answers[$index] ?? '');
            if (! is_string($answer)) {
                return null;
            }
            $original = (string) $nodes[$index]['text'];
            $before = preg_match('/^\s/u', $original) === 1 ? ' ' : '';
            $after = preg_match('/\s$/u', $original) === 1 ? ' ' : '';
            $nodes[$index]['text'] = $before.($to === Locale::Fa ? $answer : Digits::toLatin($answer)).$after;
        }

        return $nodes;
    }

    /**
     * @param  array<string, TextItem>  $texts
     * @return list<array<string, TextItem>>
     */
    private function batches(array $texts, int $size): array
    {
        $batches = [];
        $current = [];
        $characters = 0;
        foreach ($texts as $key => $text) {
            $length = mb_strlen($text->text());
            if ($current !== [] && (count($current) >= $size || $characters + $length > self::BATCH_CHARACTERS)) {
                $batches[] = $current;
                $current = [];
                $characters = 0;
            }
            $current[$key] = $text;
            $characters += $length;
        }

        return $current === [] ? $batches : [...$batches, $current];
    }

    /**
     * @param  string|list<array<string, mixed>>  $value
     */
    private function remember(TextItem $text, Locale $to, string|array $value): void
    {
        $this->cache->put($this->cacheKey($text, $to), $value, now()->addDays(self::REMEMBER_DAYS));
    }

    private function cacheKey(TextItem $text, Locale $to): string
    {
        return 'walnut.translation.'.sha1($this->config->fingerprint($to).$text->key());
    }

    private static function shorten(string $text, int $max): string
    {
        $short = mb_substr($text, 0, max(1, $max - 1));
        $space = mb_strrpos($short, ' ');

        return ($space !== false && $space > $max / 2 ? mb_substr($short, 0, $space) : $short).'…';
    }
}
