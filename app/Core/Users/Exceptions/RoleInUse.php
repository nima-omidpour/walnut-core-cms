<?php

declare(strict_types=1);

namespace App\Core\Users\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * A role that still has users cannot be deleted. Answered with 422 and code "role_in_use".
 */
final class RoleInUse extends RuntimeException
{
    public function __construct(int $users)
    {
        parent::__construct(__('This role is still assigned to :count user(s). Move them to another role first.', ['count' => $users]));
    }

    public function render(): JsonResponse
    {
        return new JsonResponse(['message' => $this->getMessage(), 'code' => 'role_in_use'], 422);
    }
}
