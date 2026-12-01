<?php

declare(strict_types=1);

namespace App\Core\Users\Http\Resources;

use App\Core\Api\Http\Resources\ApiResource;
use App\Core\Users\Data\UserData;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Wraps UserData in the API envelope; UserData defines the shape and the TypeScript type.
 */
final class UserResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var User $user */
        $user = $this->resource;

        return UserData::fromModel($user)->toArray();
    }
}
