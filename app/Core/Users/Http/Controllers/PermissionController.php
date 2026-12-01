<?php

declare(strict_types=1);

namespace App\Core\Users\Http\Controllers;

use App\Core\Modules\PermissionRegistry;
use Illuminate\Http\JsonResponse;

/**
 * GET /permissions: every permission the core and enabled modules declare, grouped by module,
 * for the role editor's permission matrix.
 */
final class PermissionController
{
    public function __invoke(PermissionRegistry $registry): JsonResponse
    {
        $groups = [];
        foreach ($registry->byModule() as $module => $permissions) {
            $groups[] = ['module' => $module, 'permissions' => $permissions];
        }

        usort($groups, fn (array $a, array $b): int => strcmp($a['module'], $b['module']));

        return new JsonResponse(['data' => $groups]);
    }
}
