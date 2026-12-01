<?php

use App\Core\Users\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => seedRoles());

function role(string $name): Role
{
    return Role::query()->where('name', $name)->sole();
}

describe('UserPolicy', function () {
    it('lets Super Admin and Admin manage users, and nobody else', function (string $actorRole, bool $allowed) {
        $actor = userWithRole($actorRole);
        $other = userWithRole('Author');

        expect($actor->can('viewAny', User::class))->toBe($allowed)
            ->and($actor->can('view', $other))->toBe($allowed)
            ->and($actor->can('create', User::class))->toBe($allowed)
            ->and($actor->can('update', $other))->toBe($allowed)
            ->and($actor->can('delete', $other))->toBe($allowed);
    })->with([
        'Super Admin' => ['Super Admin', true],
        'Admin' => ['Admin', true],
        'Editor' => ['Editor', false],
        'Author' => ['Author', false],
    ]);

    it('denies a user without any role', function () {
        $actor = User::factory()->create();

        expect($actor->can('viewAny', User::class))->toBeFalse()
            ->and($actor->can('create', User::class))->toBeFalse();
    });

    it('stops an Admin editing or deleting a Super Admin, but not the reverse', function () {
        $admin = userWithRole('Admin');
        $superAdmin = userWithRole('Super Admin');

        expect($admin->can('view', $superAdmin))->toBeTrue()
            ->and($admin->can('update', $superAdmin))->toBeFalse()
            ->and($admin->can('delete', $superAdmin))->toBeFalse()
            ->and($superAdmin->can('update', $admin))->toBeTrue()
            ->and($superAdmin->can('delete', $admin))->toBeTrue();
    });

    it('lets an Admin manage another Admin', function () {
        $admin = userWithRole('Admin');
        $peer = userWithRole('Admin');

        expect($admin->can('update', $peer))->toBeTrue()->and($admin->can('delete', $peer))->toBeTrue();
    });

    it('never lets anyone delete themselves', function () {
        $superAdmin = userWithRole('Super Admin');

        expect($superAdmin->can('update', $superAdmin))->toBeTrue()
            ->and($superAdmin->can('delete', $superAdmin))->toBeFalse();
    });
});

describe('RolePolicy', function () {
    it('lets Super Admin and Admin manage roles, and nobody else', function (string $actorRole, bool $allowed) {
        $actor = userWithRole($actorRole);
        $custom = Role::query()->create(['name' => 'Reviewer', 'guard_name' => 'web', 'level' => 10, 'is_system' => false]);

        expect($actor->can('viewAny', Role::class))->toBe($allowed)
            ->and($actor->can('view', $custom))->toBe($allowed)
            ->and($actor->can('create', Role::class))->toBe($allowed)
            ->and($actor->can('update', $custom))->toBe($allowed)
            ->and($actor->can('delete', $custom))->toBe($allowed);
    })->with([
        'Super Admin' => ['Super Admin', true],
        'Admin' => ['Admin', true],
        'Editor' => ['Editor', false],
        'Author' => ['Author', false],
    ]);

    it('protects Super Admin from everyone, even a Super Admin', function () {
        $superAdmin = userWithRole('Super Admin');

        expect($superAdmin->can('update', role('Super Admin')))->toBeFalse()
            ->and($superAdmin->can('delete', role('Super Admin')))->toBeFalse();
    });

    it('does not let an Admin touch a role above theirs', function () {
        $admin = userWithRole('Admin');
        $high = Role::query()->create(['name' => 'Director', 'guard_name' => 'web', 'level' => 90, 'is_system' => false]);

        expect($admin->can('update', $high))->toBeFalse()
            ->and($admin->can('delete', $high))->toBeFalse();
    });

    it('never lets system roles be deleted', function () {
        $superAdmin = userWithRole('Super Admin');

        expect($superAdmin->can('delete', role('Editor')))->toBeFalse()
            ->and($superAdmin->can('update', role('Editor')))->toBeTrue();
    });
});
