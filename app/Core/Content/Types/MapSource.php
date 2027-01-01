<?php

declare(strict_types=1);

namespace App\Core\Content\Types;

use App\Core\I18n\Locale;

/**
 * Where a place is picked from, for a text field with a map (ADR 0024). A module implements it: the
 * core names no map service of its own. Made by the container when the editor asks for it.
 */
interface MapSource
{
    public function map(): MapView;

    /**
     * What is known about a place, by the names of the entry's text fields, in the language of the
     * entry: ['street' => '...']. Empty when nothing is known or the service does not answer.
     *
     * @return array<string, string>
     */
    public function valuesAt(float $latitude, float $longitude, Locale $locale): array;
}
