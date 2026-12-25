<?php

declare(strict_types=1);

namespace App\Core\Forms\Support;

/**
 * Keeps a spreadsheet from running a visitor's text as a formula (docs/07 "Public forms"). Excel may
 * split a file at semicolons or tabs instead of commas, depending on the computer's region, so a
 * formula sign is also made harmless after anything that could start a new cell.
 */
final class CsvCell
{
    public static function escape(string $value): string
    {
        if ($value !== '' && in_array($value[0], ["\t", "\r", "\n"], true)) {
            $value = "'".$value;
        }

        // Scrubbed, so that broken UTF-8 cannot make the pattern fail.
        return (string) preg_replace('/(^|[;,|\t\r\n])([\s"\']*)(?=[=+\-@＝＋－＠])/u', "$1$2'", mb_scrub($value, 'UTF-8'));
    }
}
