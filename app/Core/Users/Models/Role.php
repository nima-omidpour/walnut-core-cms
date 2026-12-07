<?php

declare(strict_types=1);

namespace App\Core\Users\Models;

use Spatie\Permission\Models\Role as SpatieRole;

/**
 * A role with a rank. Used instead of the package's model (config/permission.php).
 *
 * @property int $level rank for "higher role" checks (Super Admin 100, Admin 80, Editor 50, Author 20)
 * @property bool $is_system system roles cannot be renamed or deleted
 * @property bool $requires_two_factor members must set up two-factor authentication (task 3.6)
 */
final class Role extends SpatieRole
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'level' => 'integer',
            'is_system' => 'boolean',
            'requires_two_factor' => 'boolean',
        ];
    }
}
