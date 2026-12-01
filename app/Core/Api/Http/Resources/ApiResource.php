<?php

declare(strict_types=1);

namespace App\Core\Api\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Base for admin API resources: `{ "data": ... }` for one item, and for a page of items
 * `{ "data": [...], "meta": {...}, "links": {...} }` (see ApiResourceCollection).
 */
abstract class ApiResource extends JsonResource
{
    /**
     * @param  mixed  $resource
     */
    protected static function newCollection($resource): ApiResourceCollection
    {
        return new ApiResourceCollection($resource, static::class);
    }
}
