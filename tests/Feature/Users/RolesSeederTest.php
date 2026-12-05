<?php

use App\Core\Modules\PermissionRegistry;
use App\Core\Users\Actions\SyncPermissions;
use App\Core\Users\Models\Role;
use App\Core\Users\Support\DefaultRoles;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

it('creates the four system roles with their levels', function () {
    $this->seed(DatabaseSeeder::class);

    $roles = Role::query()->orderByDesc('level')->get();

    expect($roles->pluck('name')->all())->toBe(['Super Admin', 'Admin', 'Editor', 'Author'])
        ->and($roles->pluck('level')->all())->toBe([100, 80, 50, 20])
        ->and($roles->every(fn (Role $role) => $role->is_system))->toBeTrue();
});

it('gives Super Admin every registered permission', function () {
    seedRoles();

    $registered = app(PermissionRegistry::class)->all();
    $held = Role::query()->where('name', DefaultRoles::SUPER_ADMIN)->sole()->permissions->pluck('name')->sort()->values()->all();

    expect($registered)->not->toBeEmpty()->and($held)->toBe($registered);
});

it('gives Admin user and role management, and Editor and Author none of it', function () {
    seedRoles();

    $permissionsOf = fn (string $name): array => Role::query()->where('name', $name)->sole()
        ->permissions->pluck('name')->sort()->values()->all();
    $allContent = [
        'content.create', 'content.delete', 'content.delete_any', 'content.publish',
        'content.terms', 'content.update', 'content.update_any', 'content.view',
    ];

    expect($permissionsOf('Admin'))->toBe([
        // Raw HTML blocks (content.html) are Admin-only by default.
        ...array_slice($allContent, 0, 3), 'content.html', ...array_slice($allContent, 3),
        'roles.create', 'roles.delete', 'roles.update', 'roles.view',
        'users.create', 'users.delete', 'users.update', 'users.view',
    ])
        ->and($permissionsOf('Editor'))->toBe($allContent)
        // Authors manage their own entries and cannot publish.
        ->and($permissionsOf('Author'))->toBe(['content.create', 'content.delete', 'content.update', 'content.view']);
});

it('can be run again without duplicating or removing changes', function () {
    seedRoles();
    $admin = Role::query()->where('name', 'Admin')->sole();
    $admin->revokePermissionTo('users.delete');

    seedRoles();

    expect(Role::query()->count())->toBe(4)
        ->and(Permission::query()->count())->toBe(count(app(PermissionRegistry::class)->all()))
        // The seeder only adds missing defaults, so a deliberate removal comes back.
        ->and($admin->refresh()->hasPermissionTo('users.delete'))->toBeTrue();
});

it('adds a newly enabled module permissions to Super Admin', function () {
    seedRoles();
    app(PermissionRegistry::class)->register('Blog', ['blog.view']);

    app(SyncPermissions::class)->handle();

    expect(Permission::query()->where('name', 'blog.view')->exists())->toBeTrue()
        ->and(Role::query()->where('name', 'Super Admin')->sole()->hasPermissionTo('blog.view'))->toBeTrue()
        ->and(Role::query()->where('name', 'Admin')->sole()->hasPermissionTo('blog.view'))->toBeFalse();
});

it('syncs from the permissions:sync command', function () {
    seedRoles();
    app(PermissionRegistry::class)->register('Blog', ['blog.view']);

    $this->artisan('permissions:sync')->assertSuccessful();

    expect(Permission::query()->where('name', 'blog.view')->exists())->toBeTrue();
});
