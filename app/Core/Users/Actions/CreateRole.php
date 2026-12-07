<?php

declare(strict_types=1);

namespace App\Core\Users\Actions;

use App\Core\Users\Exceptions\PrivilegeEscalation;
use App\Core\Users\Models\Role;
use App\Core\Users\Support\PrivilegeGuard;
use App\Models\User;
use Illuminate\Database\ConnectionInterface;
use Spatie\Permission\Models\Permission;

/**
 * Creates a custom role. Its level must be below the actor's own, and the actor can only give
 * it permissions they hold themselves.
 */
final class CreateRole
{
    public function __construct(
        private readonly PrivilegeGuard $guard,
        private readonly ConnectionInterface $database,
    ) {}

    /**
     * @param  array{name: string, level: int, permissions: list<string>, requires_two_factor?: bool}  $data  validated input
     *
     * @throws PrivilegeEscalation
     */
    public function handle(User $actor, array $data): Role
    {
        if ($data['level'] >= $this->guard->level($actor)) {
            throw PrivilegeEscalation::higherRole();
        }

        $this->guard->assertMayGrantPermissions($actor, $data['permissions']);

        return $this->database->transaction(function () use ($data): Role {
            $role = new Role;
            $role->name = $data['name'];
            $role->guard_name = 'web';
            $role->level = $data['level'];
            $role->is_system = false;
            $role->requires_two_factor = $data['requires_two_factor'] ?? false;
            $role->save();

            $role->syncPermissions(Permission::query()->whereIn('name', $data['permissions'])->get());

            return $role->refresh();
        });
    }
}
