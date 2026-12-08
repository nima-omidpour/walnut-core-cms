<?php

declare(strict_types=1);

namespace App\Core\Forms\Support;

/** Keeps a spreadsheet from running a visitor's text as a formula (docs/07 "Public forms"). */
final class CsvCell
{
    public static function escape(string $value): string
    {
        return $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$value : $value;
    }
}
