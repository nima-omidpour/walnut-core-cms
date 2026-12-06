<?php

declare(strict_types=1);

namespace App\Core\Site\View;

use App\Core\Content\Blocks\Media\MediaImage;

/**
 * One filled custom field of an entry, ready for a template (task 3.2): `text` is plain text for
 * `{{ }}`, `url` is set for an address field (already checked to be http or https), `image` for a
 * media field. `value` is the stored value for themes that want to format it themselves.
 */
final readonly class EntryFieldValue
{
    public function __construct(
        public string $name,
        /** The field's translated label. */
        public string $label,
        /** The field type: text, textarea, number, boolean, select, url, date or media. */
        public string $type,
        public string $text,
        public mixed $value,
        public ?string $url = null,
        public ?MediaImage $image = null,
    ) {}
}
