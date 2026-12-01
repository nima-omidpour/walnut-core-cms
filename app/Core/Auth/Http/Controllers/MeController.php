<?php

declare(strict_types=1);

namespace App\Core\Auth\Http\Controllers;

use App\Core\Auth\Http\UserPayload;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * GET /api/admin/v1/me: the signed-in user and the permissions they hold, so the admin can
 * hide what they cannot do. The server still checks every action.
 */
final class MeController
{
    public function __invoke(Request $request, UserPayload $payload): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return new JsonResponse(['data' => $payload->for($user)]);
    }
}
