<?php

declare(strict_types=1);

namespace App\Core\Content\Support;

use App\Core\I18n\Digits;

/**
 * Turns a title (or a slug someone typed) into a URL slug that keeps Persian readable:
 * `راهنمای انتخاب بیمه برای کسب‌وکارهای کوچک` → `راهنمای-انتخاب-بیمه-برای-کسب-وکارهای-کوچک`.
 *
 * - Arabic letter forms become their Persian ones (ي ى → ی, ك → ک, ة → ه, أ إ → ا, ؤ → و, ۀ → ه),
 *   so the same word always gives the same slug whichever keyboard typed it.
 * - Persian and Arabic-Indic digits become Latin digits.
 * - Diacritics (harakat) and the tatweel are removed.
 * - The zero-width non-joiner splits words like a space (`می‌خواهم` → `می-خواهم`); other
 *   invisible characters are removed.
 * - Latin letters are lower-cased. Anything that is not a letter or a digit (spaces, punctuation,
 *   emoji, symbols) becomes a single dash, with no dash at either end.
 * - The result is at most MAX_LENGTH characters, cut at a dash when possible.
 *
 * Needs only mbstring (no intl), so it works on any shared host.
 */
final class SlugNormalizer
{
    /** Matches the `slug` columns (entries and terms), which are VARCHAR(190). */
    public const MAX_LENGTH = 190;

    /** Decomposed alef forms (letter + combining mark) that must survive mark removal. */
    private const COMPOSE = [
        "\u{0627}\u{0653}" => 'آ',
        "\u{0627}\u{0654}" => 'ا',
        "\u{0627}\u{0655}" => 'ا',
        "\u{0648}\u{0654}" => 'و',
        "\u{064A}\u{0654}" => 'ئ',
        "\u{06CC}\u{0654}" => 'ئ',
        "\u{0647}\u{0654}" => 'ه',
    ];

    /** Arabic letter forms → the Persian letter used in slugs. */
    private const LETTERS = [
        'ي' => 'ی', // Arabic yeh
        'ى' => 'ی', // alef maksura
        'ك' => 'ک', // Arabic kaf
        'ة' => 'ه', // teh marbuta
        'ۀ' => 'ه', // heh with yeh above
        'ە' => 'ه',
        'أ' => 'ا',
        'إ' => 'ا',
        'ٱ' => 'ا',
        'ؤ' => 'و',
    ];

    public function normalize(string $text, int $maxLength = self::MAX_LENGTH): string
    {
        $slug = strtr($text, self::COMPOSE);
        $slug = strtr($slug, self::LETTERS);
        $slug = Digits::toLatin($slug);

        // ZWNJ separates parts of a Persian word: keep that boundary as a dash.
        $slug = str_replace("\u{200C}", ' ', $slug);
        // Other zero-width characters, the tatweel and combining marks (harakat, superscript
        // alef) carry no meaning in a URL.
        $slug = (string) preg_replace('/[\x{200B}\x{200D}\x{2060}\x{FEFF}\x{0640}]|\p{M}/u', '', $slug);

        $slug = mb_strtolower($slug, 'UTF-8');
        $slug = (string) preg_replace('/[^\p{L}\p{N}]+/u', '-', $slug);
        $slug = trim($slug, '-');

        return $this->truncate($slug, $maxLength);
    }

    /**
     * Shortens a slug to at most $maxLength characters, cutting at the last dash so a word is not
     * split in half (unless that would throw away more than half of what is allowed).
     */
    public function truncate(string $slug, int $maxLength = self::MAX_LENGTH): string
    {
        if ($maxLength < 1) {
            return '';
        }
        if (mb_strlen($slug, 'UTF-8') <= $maxLength) {
            return $slug;
        }

        $cut = mb_substr($slug, 0, $maxLength, 'UTF-8');
        $nextIsBoundary = mb_substr($slug, $maxLength, 1, 'UTF-8') === '-';
        $lastDash = mb_strrpos($cut, '-', 0, 'UTF-8');

        if (! $nextIsBoundary && $lastDash !== false && $lastDash >= intdiv($maxLength, 2)) {
            $cut = mb_substr($cut, 0, $lastDash, 'UTF-8');
        }

        return trim($cut, '-');
    }
}
