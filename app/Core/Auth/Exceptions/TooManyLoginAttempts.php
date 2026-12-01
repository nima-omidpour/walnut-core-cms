<?php

declare(strict_types=1);

namespace App\Core\Auth\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * Login is throttled. The response is the same whether or not the account exists.
 */
final class TooManyLoginAttempts extends RuntimeException
{
    public function __construct(public readonly int $retryAfterSeconds)
    {
        parent::__construct('Too many login attempts.');
    }

    public function render(): JsonResponse
    {
        $minutes = max(1, (int) ceil($this->retryAfterSeconds / 60));

        return new JsonResponse([
            'message' => __('Too many login attempts. Try again in :minutes minute(s).', ['minutes' => $minutes]),
            'code' => 'too_many_requests',
        ], 429, ['Retry-After' => (string) max(1, $this->retryAfterSeconds)]);
    }
}
