<?php

declare(strict_types=1);

namespace App\Core\Content\Http\Controllers;

use App\Core\Content\Actions\DescribePlace;
use App\Core\Content\Http\Requests\DescribePlaceRequest;
use App\Core\Content\Types\ContentTypeRegistry;
use Illuminate\Http\JsonResponse;

/**
 * GET /content-types/{type}/fields/{field}/place (ADR 0024): texts for other fields of an entry,
 * from the place picked on the map of this one. Empty when nothing is known about it.
 */
final class PlaceController
{
    public function __invoke(DescribePlaceRequest $request, string $type, string $field, ContentTypeRegistry $types, DescribePlace $describe): JsonResponse
    {
        $declared = $types->get($type)?->field($field);
        abort_if($declared?->map === null, 404);

        $values = $describe->handle($declared, $request->float('latitude'), $request->float('longitude'), $request->entryLocale());

        // An object, also when it is empty.
        return new JsonResponse(['data' => ['values' => (object) $values]]);
    }
}
