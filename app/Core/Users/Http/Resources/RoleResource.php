<?php

declare(strict_types=1);

namespace App\Core\Users\Http\Resources;

use App\Core\Api\Http\Resources\ApiResource;
use App\Core\Users\Data\RoleData;
use App\Core\Users\Models\Role;
use Illuminate\Http\Request;

/**
 * Wraps RoleData in the API envelope; RoleData defines the shape and the TypeScript type.
 */
final class RoleResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Role $role */
        $role = $this->resource;

        return RoleData::fromModel($role)->toArray();
    }
}
