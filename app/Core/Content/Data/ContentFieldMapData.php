<?php

declare(strict_types=1);

namespace App\Core\Content\Data;

use App\Core\Content\Types\MapView;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** The map a text field's place is picked on (ADR 0024). */
#[TypeScript]
final class ContentFieldMapData extends Data
{
    /**
     * @param  list<string>  $fills  names of the text fields a picked place can fill in
     */
    public function __construct(
        /** Address of the map's pictures, with {z}, {x} and {y}. */
        public string $tiles,
        public string $credit,
        public ?string $credit_url,
        /** Shown before a place is picked. */
        public float $latitude,
        public float $longitude,
        public array $fills,
    ) {}

    /**
     * @param  list<string>  $fills
     */
    public static function fromView(MapView $view, array $fills): self
    {
        return new self($view->tiles, $view->credit, $view->creditUrl, $view->center[0], $view->center[1], $fills);
    }
}
