<?php

declare(strict_types=1);

namespace App\Core\Users\Actions;

use App\Core\Activity\Support\ActivityLog;
use App\Core\Api\Exceptions\EditConflict;
use App\Core\Api\Support\OptimisticLock;
use App\Core\Users\Exceptions\PrivilegeEscalation;
use App\Core\Users\Models\Role;
use App\Core\Users\Support\DefaultRoles;
use App\Core\Users\Support\PrivilegeGuard;
use App\Models\User;
use Illuminate\Database\ConnectionInterface;
use Spatie\Permission\Models\Permission;

/**
 * Updates a role. Only the given fields change.
 *
 * - Super Admin is protected: it always holds every permission and cannot be changed, except
 *   whether two-factor is required, which only a Super Admin may switch.
 * - System roles keep their name and level; their permissions can be edited.
 * - The actor cannot edit a role above their own level, give a role permissions they do not
 *   hold themselves, or set a level at or above their own. Removing permissions is always allowed.
 */
final class UpdateRole
{
    public function __construct(
        private readonly PrivilegeGuard $guard,
        private readonly ConnectionInterface $database,
    ) {}

    /**
     * @param  array{name?: string, level?: int, permissions?: list<string>, requires_two_factor?: bool, updated_at?: string|null}  $data  validated input
     *
     * @throws EditConflict when updated_at is given and the role changed since
     * @throws PrivilegeEscalation
     */
    public function handle(User $actor, Role $role, array $data): Role
    {
        // Super Admin: only whether two-factor is required can change, and only by a Super Admin.
        if ($role->name === DefaultRoles::SUPER_ADMIN
            && (array_intersect_key($data, array_flip(['name', 'level', 'permissions'])) !== []
                || ! $this->guard->isSuperAdmin($actor))) {
            throw PrivilegeEscalation::protectedRole();
        }

        $this->guard->assertMayManageRole($actor, $role);

        $renames = isset($data['name']) && $data['name'] !== $role->name;
        $relevels = isset($data['level']) && $data['level'] !== $role->level;

        if ($role->is_system && ($renames || $relevels)) {
            throw PrivilegeEscalation::protectedRole();
        }

        if ($relevels && $data['level'] >= $this->guard->level($actor)) {
            throw PrivilegeEscalation::higherRole();
        }

        $permissions = null;
        if (isset($data['permissions'])) {
            /** @var list<string> $current */
            $current = $role->permissions()->pluck('name')->all();
            $this->guard->assertMayGrantPermissions($actor, array_values(array_diff($data['permissions'], $current)));
            $permissions = Permission::query()->whereIn('name', $data['permissions'])->get();
        }

        $this->database->transaction(function () use ($actor, $role, $data, $permissions): void {
            // Refuse to overwrite a save that happened after the client loaded the role (409).
            OptimisticLock::check(
                Role::query()->lockForUpdate()->findOrFail($role->id),
                $data['updated_at'] ?? null,
            );

            if (isset($data['name'])) {
                $role->name = $data['name'];
            }
            if (isset($data['level'])) {
                $role->level = $data['level'];
            }
            if (isset($data['requires_two_factor'])) {
                $role->requires_two_factor = $data['requires_two_factor'];
            }
            $role->save();

            if ($permissions !== null) {
                // The activity log shows which permissions a role gained or lost (task 2.6).
                $before = $role->permissions()->pluck('name')->sort()->values()->all();
                $role->syncPermissions($permissions);
                $after = $role->permissions()->pluck('name')->sort()->values()->all();

                $changes = ActivityLog::diff(['permissions' => $before], ['permissions' => $after]);
                if ($changes !== []) {
                    ActivityLog::record(ActivityLog::USERS, 'permissions_changed', $role, $role->name, $changes, $actor);
                }
            }
        });

        return $role->refresh();
    }
}
