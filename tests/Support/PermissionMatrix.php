<?php

declare(strict_types=1);

namespace Tests\Support;

/**
 * Every /api/admin/v1 route and the single permission that protects it (docs/07 "Permission
 * matrix test"). tests/Feature/Users/PermissionMatrixTest.php walks the real routes and fails
 * if one is missing here, then proves each entry: a signed-in user with no permission gets 403,
 * and a user with just that permission gets past the permission check.
 *
 * Adding a route to the API means adding a row here, which forces you to name its permission.
 */
final class PermissionMatrix
{
    /**
     * Routes open to every signed-in user, by design.
     *
     * @return list<string>
     */
    public static function openToSignedInUsers(): array
    {
        return ['admin.api.me'];
    }

    /**
     * @return array<string, array{method: string, uri: string, permission: string, body: array<string, mixed>}> route name => details
     */
    public static function routes(): array
    {
        return [
            'admin.api.users.index' => ['method' => 'GET', 'uri' => '/api/admin/v1/users', 'permission' => 'users.view', 'body' => []],
            'admin.api.users.store' => ['method' => 'POST', 'uri' => '/api/admin/v1/users', 'permission' => 'users.create', 'body' => []],
            'admin.api.users.show' => ['method' => 'GET', 'uri' => '/api/admin/v1/users/{user}', 'permission' => 'users.view', 'body' => []],
            'admin.api.users.update' => ['method' => 'PATCH', 'uri' => '/api/admin/v1/users/{user}', 'permission' => 'users.update', 'body' => []],
            'admin.api.users.destroy' => ['method' => 'DELETE', 'uri' => '/api/admin/v1/users/{user}', 'permission' => 'users.delete', 'body' => []],
            'admin.api.roles.index' => ['method' => 'GET', 'uri' => '/api/admin/v1/roles', 'permission' => 'roles.view', 'body' => []],
            'admin.api.roles.store' => ['method' => 'POST', 'uri' => '/api/admin/v1/roles', 'permission' => 'roles.create', 'body' => []],
            'admin.api.roles.show' => ['method' => 'GET', 'uri' => '/api/admin/v1/roles/{role}', 'permission' => 'roles.view', 'body' => []],
            'admin.api.roles.update' => ['method' => 'PATCH', 'uri' => '/api/admin/v1/roles/{role}', 'permission' => 'roles.update', 'body' => []],
            'admin.api.roles.destroy' => ['method' => 'DELETE', 'uri' => '/api/admin/v1/roles/{role}', 'permission' => 'roles.delete', 'body' => []],
            'admin.api.permissions.index' => ['method' => 'GET', 'uri' => '/api/admin/v1/permissions', 'permission' => 'roles.view', 'body' => []],
        ];
    }
}
