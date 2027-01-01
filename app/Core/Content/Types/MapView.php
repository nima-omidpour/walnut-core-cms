<?php

declare(strict_types=1);

namespace App\Core\Content\Types;

use InvalidArgumentException;

/** The map shown while a place is picked (ADR 0024). */
final readonly class MapView
{
    /**
     * @param  string  $tiles  address of the map's pictures, with {z}, {x} and {y}
     * @param  string  $credit  whose map it is, as plain text
     * @param  string|null  $creditUrl  https address the credit links to
     * @param  array{float, float}  $center  latitude and longitude shown before a place is picked
     */
    public function __construct(
        public string $tiles,
        public string $credit,
        public array $center,
        public ?string $creditUrl = null,
    ) {
        if ($creditUrl !== null && ! str_starts_with($creditUrl, 'https://')) {
            throw new InvalidArgumentException('The credit of a map links to an https address.');
        }
    }

    /** The other site its pictures come from, for the admin's CSP; null when it is this site. */
    public function origin(): ?string
    {
        // Only a plain host name: what goes into the header can hold nothing else.
        return preg_match('~^https://([A-Za-z0-9.\-]+(?::\d{1,5})?)/~', $this->tiles, $match) === 1
            ? 'https://'.strtolower($match[1])
            : null;
    }
}
