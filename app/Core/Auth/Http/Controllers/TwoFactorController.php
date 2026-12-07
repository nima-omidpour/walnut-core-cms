<?php

declare(strict_types=1);

namespace App\Core\Auth\Http\Controllers;

use App\Core\Auth\Actions\ConfirmTwoFactorSetup;
use App\Core\Auth\Actions\DisableTwoFactor;
use App\Core\Auth\Actions\RegenerateRecoveryCodes;
use App\Core\Auth\Actions\StartTwoFactorSetup;
use App\Core\Auth\Http\Requests\TwoFactorCodeRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The signed-in user's own two-factor settings (task 3.6). Thin: all logic is in Actions.
 */
final class TwoFactorController
{
    public function store(Request $request, StartTwoFactorSetup $start): JsonResponse
    {
        return new JsonResponse(['data' => $start->handle($this->user($request))->toArray()]);
    }

    public function confirm(TwoFactorCodeRequest $request, ConfirmTwoFactorSetup $confirm): JsonResponse
    {
        $codes = $confirm->handle($request, $this->user($request), $request->string('code')->toString());

        return new JsonResponse(['data' => $codes->toArray()]);
    }

    public function recoveryCodes(Request $request, RegenerateRecoveryCodes $regenerate): JsonResponse
    {
        return new JsonResponse(['data' => $regenerate->handle($request, $this->user($request))->toArray()]);
    }

    public function destroy(Request $request, DisableTwoFactor $disable): Response
    {
        $user = $this->user($request);
        $disable->handle($request, $user, $user);

        return new Response(status: 204);
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
