<?php

declare(strict_types=1);

namespace App\Core\Users\Support;

/**
 * The four system roles and what they may do by default (docs/04, docs/07).
 *
 * Other modules add their own permissions to Editor and Author when they ship (for example
 * content.* in M1); Admins can change any role's permissions afterwards. Super Admin always
 * holds every registered permission.
 */
final class DefaultRoles
{
    public const SUPER_ADMIN = 'Super Admin';

    public const ADMIN = 'Admin';

    public const EDITOR = 'Editor';

    public const AUTHOR = 'Author';

    /**
     * @return array<string, array{level: int, permissions: list<string>|null}> null means every permission
     */
    public static function definitions(): array
    {
        return [
            self::SUPER_ADMIN => ['level' => 100, 'permissions' => null],
            self::ADMIN => ['level' => 80, 'permissions' => [
                'users.view', 'users.create', 'users.update', 'users.delete',
                'roles.view', 'roles.create', 'roles.update', 'roles.delete',
            ]],
            self::EDITOR => ['level' => 50, 'permissions' => []],
            self::AUTHOR => ['level' => 20, 'permissions' => []],
        ];
    }
}
