<?php

declare(strict_types=1);

namespace App\Core\Users\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * How many users hold each role.
 *
 * Counted straight from the pivot table instead of `Role::withCount('users')`, because that
 * relation asks the package for the user model of the *default guard*, and after `auth:sanctum`
 * ran the default guard is "sanctum", which has no user provider in config/auth.php.
 */
final class RoleUserCounts
{
    /**
     * @param  list<int>  $roleIds
     * @return array<int, int> role id => user count (roles without users are missing)
     */
    public static function for(array $roleIds): array
    {
        if ($roleIds === []) {
            return [];
        }

        $rows = DB::table((string) config('permission.table_names.model_has_roles', 'model_has_roles'))
            ->whereIn('role_id', $roleIds)
            ->where('model_type', (new User)->getMorphClass())
            ->selectRaw('role_id, count(*) as aggregate')
            ->groupBy('role_id')
            ->get();

        $counts = [];
        foreach ($rows as $row) {
            $counts[(int) $row->role_id] = (int) $row->aggregate;
        }

        return $counts;
    }

    public static function forRole(int $roleId): int
    {
        return self::for([$roleId])[$roleId] ?? 0;
    }
}
