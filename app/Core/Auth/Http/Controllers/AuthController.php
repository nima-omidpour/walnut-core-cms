<?php

declare(strict_types=1);

namespace App\Core\Auth\Http\Controllers;

use App\Core\Auth\Actions\ConfirmPassword;
use App\Core\Auth\Actions\LogIn;
use App\Core\Auth\Actions\LogOut;
use App\Core\Auth\Actions\PassTwoFactorChallenge;
use App\Core\Auth\Actions\ResetPassword;
use App\Core\Auth\Actions\SendPasswordResetLink;
use App\Core\Auth\Http\Requests\ConfirmPasswordRequest;
use App\Core\Auth\Http\Requests\ForgotPasswordRequest;
use App\Core\Auth\Http\Requests\LoginRequest;
use App\Core\Auth\Http\Requests\ResetPasswordRequest;
use App\Core\Auth\Http\Requests\TwoFactorChallengeRequest;
use App\Core\Auth\Http\UserPayload;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Session (cookie) authentication endpoints for the admin SPA. Thin: all logic is in Actions.
 */
final class AuthController
{
    public function login(LoginRequest $request, LogIn $logIn, UserPayload $payload): JsonResponse
    {
        $user = $logIn->handle($request, $request->string('login')->toString(), $request->string('password')->toString());

        // The password was right, but a two-factor code is needed (POST /admin/two-factor-challenge).
        if ($user === null) {
            return new JsonResponse(['two_factor' => true]);
        }

        return new JsonResponse(['data' => $payload->for($user)]);
    }

    public function twoFactorChallenge(TwoFactorChallengeRequest $request, PassTwoFactorChallenge $challenge, UserPayload $payload): JsonResponse
    {
        $user = $challenge->handle(
            $request,
            $request->filled('code') ? $request->string('code')->toString() : null,
            $request->filled('recovery_code') ? $request->string('recovery_code')->toString() : null,
            $request->boolean('trust_device'),
        );

        return new JsonResponse(['data' => $payload->for($user)]);
    }

    public function logout(Request $request, LogOut $logOut): Response
    {
        $logOut->handle($request);

        return new Response(status: 204);
    }

    public function forgotPassword(ForgotPasswordRequest $request, SendPasswordResetLink $sendLink): JsonResponse
    {
        $sendLink->handle($request->string('email')->toString());

        return new JsonResponse([
            'message' => __('If an account with that email exists, a password reset link is on its way.'),
        ]);
    }

    public function resetPassword(ResetPasswordRequest $request, ResetPassword $resetPassword): JsonResponse
    {
        $resetPassword->handle(
            $request,
            $request->string('email')->toString(),
            $request->string('token')->toString(),
            $request->string('password')->toString(),
        );

        return new JsonResponse(['message' => __('Your password has been reset. Please sign in.')]);
    }

    public function confirmPassword(ConfirmPasswordRequest $request, ConfirmPassword $confirmPassword): Response
    {
        /** @var User $user */
        $user = $request->user();
        $confirmPassword->handle($request, $user, $request->string('password')->toString());

        return new Response(status: 204);
    }
}
