<?php

declare(strict_types=1);

namespace App\Core\Content\Types;

/**
 * Lets the editor add many rows of a list at once (ADR 0022): so many for each value of a number
 * field, numbered in a text field. Rows 2 to 8 with 4 seats each become 201, 202 ... 804.
 */
final readonly class ListNumbering
{
    public function __construct(
        /** The number field that counts up (a floor, a row of seats). */
        public string $group,
        /** The text field that gets each row's number. */
        public string $number,
    ) {}
}
