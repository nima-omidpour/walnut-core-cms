<?php

use App\Core\Modules\PermissionRegistry;
use App\Core\Users\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\Support\Browser;

uses(RefreshDatabase::class);

beforeEach(fn () => seedRoles());

function rolesAdmin(): Browser
{
    return signedIn(userWithRole('Admin'));
}

function customRole(string $name = 'Reviewer', int $level = 10): Role
{
    return Role::query()->create(['name' => $name, 'guard_name' => 'web', 'level' => $level, 'is_system' => false]);
}

describe('listing', function () {
    it('lists roles with permissions and user counts', function () {
        $browser = rolesAdmin();

        $response = $browser->json('GET', '/api/admin/v1/roles')->assertOk();

        /** @var list<array<string, mixed>> $roles */
        $roles = $response->json('data');
        $admin = collect($roles)->firstWhere('name', 'Admin');
        expect($response->json('data.*.name'))->toBe(['Super Admin', 'Admin', 'Editor', 'Author'])
            ->and($admin['level'])->toBe(80)
            ->and($admin['is_system'])->toBeTrue()
            ->and($admin['users_count'])->toBe(1)
            ->and($admin['permissions'])->toContain('users.view', 'roles.update');
    });

    it('filters by name, sorts and paginates', function () {
        $browser = rolesAdmin();
        customRole('Reviewer');
        customRole('Reporter');

        $search = $browser->json('GET', '/api/admin/v1/roles', ['filter' => ['search' => 'repo']]);
        $sorted = $browser->json('GET', '/api/admin/v1/roles', ['sort' => 'name', 'page' => ['size' => 2, 'number' => 1]]);

        expect($search->json('data.*.name'))->toBe(['Reporter'])
            ->and($sorted->json('data.*.name'))->toBe(['Admin', 'Author'])
            ->and($sorted->json('meta.total'))->toBe(6);

        $browser->json('GET', '/api/admin/v1/roles', ['sort' => 'secret'])->assertStatus(400)->assertJsonPath('code', 'invalid_query');
    });

    it('lists the declared permissions grouped by module', function () {
        app(PermissionRegistry::class)->register('Blog', ['blog.view']);

        $response = rolesAdmin()->json('GET', '/api/admin/v1/permissions')->assertOk();

        expect($response->json('data.*.module'))->toBe(['Blog', 'Content', 'Roles', 'System', 'Users'])
            ->and($response->json('data.4.permissions'))->toBe(['users.create', 'users.delete', 'users.update', 'users.view']);
    });
});

describe('create, show, update and delete', function () {
    it('creates a role below the actor with permissions the actor holds', function () {
        $response = rolesAdmin()->json('POST', '/api/admin/v1/roles', [
            'name' => 'Moderator', 'level' => 40, 'permissions' => ['users.view'],
        ])->assertCreated();

        expect($response->json('data.name'))->toBe('Moderator')
            ->and($response->json('data.level'))->toBe(40)
            ->and($response->json('data.is_system'))->toBeFalse()
            ->and($response->json('data.permissions'))->toBe(['users.view']);
    });

    it('validates a new role', function (array $payload, string $field) {
        customRole('Existing');

        rolesAdmin()->json('POST', '/api/admin/v1/roles', $payload)->assertStatus(422)->assertJsonValidationErrors($field);
    })->with([
        'missing name' => [['level' => 10, 'permissions' => []], 'name'],
        'duplicate name' => [['name' => 'Existing', 'level' => 10, 'permissions' => []], 'name'],
        'level too high' => [['name' => 'X', 'level' => 100, 'permissions' => []], 'level'],
        'level zero' => [['name' => 'X', 'level' => 0, 'permissions' => []], 'level'],
        'permissions missing' => [['name' => 'X', 'level' => 10], 'permissions'],
        'unknown permission' => [['name' => 'X', 'level' => 10, 'permissions' => ['made.up']], 'permissions.0'],
    ]);

    it('shows one role', function () {
        $role = customRole();

        rolesAdmin()->json('GET', "/api/admin/v1/roles/{$role->id}")->assertOk()->assertJsonPath('data.name', 'Reviewer');
        rolesAdmin()->json('GET', '/api/admin/v1/roles/99999')->assertNotFound();
    });

    it('renames a custom role, changes its level and permissions', function () {
        $role = customRole();

        rolesAdmin()->json('PATCH', "/api/admin/v1/roles/{$role->id}", [
            'name' => 'Senior Reviewer', 'level' => 30, 'permissions' => ['users.view', 'roles.view'],
        ])->assertOk()
            ->assertJsonPath('data.name', 'Senior Reviewer')
            ->assertJsonPath('data.level', 30)
            ->assertJsonPath('data.permissions', ['roles.view', 'users.view']);
    });

    it('edits the permissions of a system role but not its name or level', function () {
        $editor = Role::query()->where('name', 'Editor')->sole();
        $browser = rolesAdmin();

        $browser->json('PATCH', "/api/admin/v1/roles/{$editor->id}", ['permissions' => ['users.view']])
            ->assertOk()->assertJsonPath('data.permissions', ['users.view']);

        $browser->json('PATCH', "/api/admin/v1/roles/{$editor->id}", ['name' => 'Chief'])->assertForbidden();
        $browser->json('PATCH', "/api/admin/v1/roles/{$editor->id}", ['level' => 60])->assertForbidden();
    });

    it('deletes a custom role without users', function () {
        $role = customRole();

        rolesAdmin()->json('DELETE', "/api/admin/v1/roles/{$role->id}")->assertNoContent();

        expect(Role::query()->whereKey($role->id)->exists())->toBeFalse();
    });

    it('will not delete a role that still has users', function () {
        $role = customRole();
        User::factory()->create()->assignRole($role);

        rolesAdmin()->json('DELETE', "/api/admin/v1/roles/{$role->id}")
            ->assertStatus(422)->assertJsonPath('code', 'role_in_use');
    });

    it('will not delete a system role', function () {
        $author = Role::query()->where('name', 'Author')->sole();

        signedIn(userWithRole('Super Admin'))->json('DELETE', "/api/admin/v1/roles/{$author->id}")->assertForbidden();
    });
});

describe('access', function () {
    it('answers 401 to guests', function () {
        browser()->json('GET', '/api/admin/v1/roles')->assertUnauthorized();
        browser()->json('GET', '/api/admin/v1/permissions')->assertUnauthorized();
    });

    it('answers 403 to users without the permission', function (string $role) {
        $browser = signedIn(userWithRole($role));
        $target = customRole();

        $browser->json('GET', '/api/admin/v1/roles')->assertForbidden();
        $browser->json('GET', '/api/admin/v1/permissions')->assertForbidden();
        $browser->json('GET', "/api/admin/v1/roles/{$target->id}")->assertForbidden();
        $browser->json('POST', '/api/admin/v1/roles', ['name' => 'X', 'level' => 5, 'permissions' => []])->assertForbidden();
        $browser->json('PATCH', "/api/admin/v1/roles/{$target->id}", ['name' => 'Y'])->assertForbidden();
        $browser->json('DELETE', "/api/admin/v1/roles/{$target->id}")->assertForbidden();
    })->with(['Editor', 'Author']);

    it('asks for the password again before changes (423)', function () {
        $role = customRole();
        $browser = signedIn(userWithRole('Admin'), confirmed: false);

        $browser->json('GET', '/api/admin/v1/roles')->assertOk();
        $browser->json('POST', '/api/admin/v1/roles', ['name' => 'X', 'level' => 5, 'permissions' => []])->assertStatus(423);
        $browser->json('PATCH', "/api/admin/v1/roles/{$role->id}", ['name' => 'Y'])->assertStatus(423);
        $browser->json('DELETE', "/api/admin/v1/roles/{$role->id}")->assertStatus(423);
    });
});

it('keeps permission rows when a role loses them', function () {
    $role = customRole();
    $role->givePermissionTo('users.view');

    rolesAdmin()->json('PATCH', "/api/admin/v1/roles/{$role->id}", ['permissions' => []])->assertOk();

    expect(Permission::query()->where('name', 'users.view')->exists())->toBeTrue()
        ->and($role->refresh()->permissions)->toHaveCount(0);
});
