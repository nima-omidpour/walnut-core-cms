<?php

declare(strict_types=1);

namespace App\Core\Users\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * The change would leave the site without an active Super Admin (docs/07: the last Super
 * Admin cannot be deleted, demoted or locked). Answered with 422 and code "last_super_admin".
 */
final class LastSuperAdmin extends RuntimeException
{
    public function __construct()
    {
        parent::__construct(__('This is the last active Super Admin and cannot be deleted, demoted or deactivated.'));
    }

    public function render(): JsonResponse
    {
        return new JsonResponse(['message' => $this->getMessage(), 'code' => 'last_super_admin'], 422);
    }
}
