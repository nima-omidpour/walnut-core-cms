<?php

declare(strict_types=1);

namespace App\Core\Content\Http\Controllers;

use App\Core\Content\Data\ContentTypeData;
use App\Core\Content\Models\Taxonomy;
use App\Core\Content\Types\ContentType;
use App\Core\Content\Types\ContentTypeRegistry;
use Illuminate\Http\JsonResponse;

/**
 * GET /content-types (task 3.2): every registered content type, page and post first, with its
 * fields, taxonomies and templates. The admin draws its menu, lists and editor from it.
 */
final class ContentTypeController
{
    public function __invoke(ContentTypeRegistry $types): JsonResponse
    {
        /** @var list<string> $taxonomyKeys */
        $taxonomyKeys = Taxonomy::query()->orderBy('id')->pluck('key')->all();

        $data = array_map(
            fn (ContentType $type): array => ContentTypeData::fromType($type, $types, $taxonomyKeys)->toArray(),
            $types->all(),
        );

        return new JsonResponse(['data' => $data]);
    }
}
