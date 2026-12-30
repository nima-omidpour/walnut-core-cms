<?php

declare(strict_types=1);

namespace App\Core\Content\Types;

/**
 * Fields of a content type that belong together (ADR 0023). The editor shows each group as a
 * section in the middle of the screen, under the title, instead of in the side panel:
 *
 *     new ContentFieldGroup('Place', ['venue', 'address'])
 */
final readonly class ContentFieldGroup
{
    /**
     * @param  string  $label  a source string, translated with `__()` where it is shown
     * @param  list<string>  $fields  names of the type's fields, in the order they are shown
     */
    public function __construct(
        public string $label,
        public array $fields,
    ) {}
}
