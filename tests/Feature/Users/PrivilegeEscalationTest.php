<?php

use App\Core\Modules\PermissionRegistry;
use App\Core\Users\Actions\DeleteUser;
use App\Core\Users\Actions\UpdateUser;
use App\Core\Users\Exceptions\LastSuperAdmin;
use App\Core\Users\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;

uses(RefreshDatabase::class);

beforeEach(function () {
    // A permission that only Super Admin holds, to test "cannot grant what you lack".
    app(PermissionRegistry::class)->register('Blog', ['blog.view']);
    seedRoles();
});

function roleId(string $name): int
{
    return (int) Role::query()->where('name', $name)->value('id');
}

/**
 * @param  TestResponse<Response>  $response
 */
function expectEscalation(TestResponse $response): void
{
    $response->assertForbidden()->assertJsonPath('code', 'privilege_escalation');
}

describe('granting permissions', function () {
    it('stops an Admin giving a new role a permission the Admin lacks', function () {
        $admin = signedIn(userWithRole('Admin'));

        expectEscalation($admin->json('POST', '/api/admin/v1/roles', [
            'name' => 'Sneaky', 'level' => 10, 'permissions' => ['blog.view'],
        ]));

        expect(Role::query()->where('name', 'Sneaky')->exists())->toBeFalse();
    });

    it('stops an Admin adding a permission they lack to an existing role', function () {
        $editor = roleId('Editor');
        $admin = signedIn(userWithRole('Admin'));

        expectEscalation($admin->json('PATCH', "/api/admin/v1/roles/{$editor}", ['permissions' => ['blog.view']]));
    });

    it('lets an Admin keep or remove permissions they lack on a role', function () {
        $role = Role::query()->create(['name' => 'Writers', 'guard_name' => 'web', 'level' => 10, 'is_system' => false]);
        $role->givePermissionTo('blog.view', 'users.view');
        $admin = signedIn(userWithRole('Admin'));

        // Sending the unchanged list is fine, and so is removing blog.view.
        $admin->json('PATCH', "/api/admin/v1/roles/{$role->id}", ['permissions' => ['blog.view', 'users.view']])->assertOk();
        $admin->json('PATCH', "/api/admin/v1/roles/{$role->id}", ['permissions' => ['users.view']])->assertOk();
    });

    it('lets Super Admin grant any permission', function () {
        $superAdmin = signedIn(userWithRole('Super Admin'));

        $superAdmin->json('POST', '/api/admin/v1/roles', [
            'name' => 'Bloggers', 'level' => 30, 'permissions' => ['blog.view'],
        ])->assertCreated();
    });
});

describe('assigning roles', function () {
    it('stops an Admin creating a Super Admin', function () {
        $admin = signedIn(userWithRole('Admin'));

        expectEscalation($admin->json('POST', '/api/admin/v1/users', [
            'name' => 'Mallory', 'email' => 'mallory@example.com', 'password' => 'a-long-enough-passphrase',
            'roles' => [roleId('Super Admin')],
        ]));

        expect(User::query()->where('email', 'mallory@example.com')->exists())->toBeFalse();
    });

    it('stops an Admin promoting someone to Super Admin', function () {
        $author = userWithRole('Author');
        $admin = signedIn(userWithRole('Admin'));

        expectEscalation($admin->json('PATCH', "/api/admin/v1/users/{$author->id}", ['roles' => [roleId('Super Admin')]]));

        expect($author->refresh()->hasRole('Author'))->toBeTrue();
    });

    it('stops an Admin assigning a role that carries permissions they lack', function () {
        $role = Role::query()->create(['name' => 'Bloggers', 'guard_name' => 'web', 'level' => 30, 'is_system' => false]);
        $role->givePermissionTo('blog.view');
        $author = userWithRole('Author');

        expectEscalation(signedIn(userWithRole('Admin'))->json('PATCH', "/api/admin/v1/users/{$author->id}", ['roles' => [$role->id]]));
    });

    it('lets an Admin assign roles at or below their own', function () {
        $author = userWithRole('Author');
        $admin = signedIn(userWithRole('Admin'));

        $admin->json('PATCH', "/api/admin/v1/users/{$author->id}", ['roles' => [roleId('Editor')]])->assertOk();
        $admin->json('PATCH', "/api/admin/v1/users/{$author->id}", ['roles' => [roleId('Admin')]])->assertOk();
    });

    it('stops anyone changing their own roles or status', function () {
        $adminUser = userWithRole('Admin');
        $admin = signedIn($adminUser);

        expectEscalation($admin->json('PATCH', "/api/admin/v1/users/{$adminUser->id}", ['roles' => [roleId('Editor')]]));
        expectEscalation($admin->json('PATCH', "/api/admin/v1/users/{$adminUser->id}", ['is_active' => false]));

        // Other fields on their own account are fine.
        $admin->json('PATCH', "/api/admin/v1/users/{$adminUser->id}", ['name' => 'New Name'])->assertOk();
        expect($adminUser->refresh()->hasRole('Admin'))->toBeTrue()->and($adminUser->is_active)->toBeTrue();
    });

    it('stops anyone deleting themselves', function () {
        $superAdmin = userWithRole('Super Admin');
        userWithRole('Super Admin');

        signedIn($superAdmin)->json('DELETE', "/api/admin/v1/users/{$superAdmin->id}")->assertForbidden();
    });
});

describe('higher users and roles', function () {
    it('stops an Admin editing or deleting a Super Admin', function () {
        $superAdmin = userWithRole('Super Admin');
        $admin = signedIn(userWithRole('Admin'));

        $admin->json('PATCH', "/api/admin/v1/users/{$superAdmin->id}", ['name' => 'Hacked'])->assertForbidden();
        $admin->json('PATCH', "/api/admin/v1/users/{$superAdmin->id}", ['password' => 'a-long-enough-passphrase'])->assertForbidden();
        $admin->json('DELETE', "/api/admin/v1/users/{$superAdmin->id}")->assertForbidden();

        expect($superAdmin->refresh()->name)->not->toBe('Hacked');
    });

    it('stops an Admin editing or deleting a role above theirs', function () {
        $high = Role::query()->create(['name' => 'Director', 'guard_name' => 'web', 'level' => 90, 'is_system' => false]);
        $admin = signedIn(userWithRole('Admin'));

        $admin->json('PATCH', "/api/admin/v1/roles/{$high->id}", ['name' => 'Renamed'])->assertForbidden();
        $admin->json('DELETE', "/api/admin/v1/roles/{$high->id}")->assertForbidden();
    });

    it('stops an Admin creating a role at or above their own level', function () {
        $admin = signedIn(userWithRole('Admin'));

        foreach ([80, 90] as $level) {
            expectEscalation($admin->json('POST', '/api/admin/v1/roles', ['name' => "Level{$level}", 'level' => $level, 'permissions' => []]));
        }

        $admin->json('POST', '/api/admin/v1/roles', ['name' => 'Level79', 'level' => 79, 'permissions' => []])->assertCreated();
    });

    it('stops an Admin raising a custom role to their own level', function () {
        $role = Role::query()->create(['name' => 'Reviewer', 'guard_name' => 'web', 'level' => 10, 'is_system' => false]);

        expectEscalation(signedIn(userWithRole('Admin'))->json('PATCH', "/api/admin/v1/roles/{$role->id}", ['level' => 80]));
    });

    it('protects the Super Admin role from everyone', function () {
        $superAdminRole = roleId('Super Admin');
        $superAdmin = signedIn(userWithRole('Super Admin'));

        $superAdmin->json('PATCH', "/api/admin/v1/roles/{$superAdminRole}", ['permissions' => []])->assertForbidden();
        $superAdmin->json('DELETE', "/api/admin/v1/roles/{$superAdminRole}")->assertForbidden();
        expect(Role::query()->whereKey($superAdminRole)->sole()->permissions)->not->toBeEmpty();
    });
});

describe('the last Super Admin', function () {
    // Over HTTP only an active Super Admin may act on a Super Admin, so these cases are driven
    // through the Actions with an inactive Super Admin as the actor: the rule is a safety net for
    // races (two Super Admins removing each other at once) and for future callers such as the CLI.

    it('cannot be deleted', function () {
        $only = userWithRole('Super Admin');
        $actor = userWithRole('Super Admin', ['is_active' => false]);

        expect(fn () => app(DeleteUser::class)->handle($actor, $only))->toThrow(LastSuperAdmin::class);
        expect(User::query()->whereKey($only->id)->exists())->toBeTrue();
    });

    it('cannot lose the role', function () {
        $only = userWithRole('Super Admin');
        $actor = userWithRole('Super Admin', ['is_active' => false]);

        expect(fn () => app(UpdateUser::class)->handle($actor, $only, ['roles' => [roleId('Admin')]]))->toThrow(LastSuperAdmin::class);
        expect($only->refresh()->hasRole('Super Admin'))->toBeTrue();
    });

    it('cannot be deactivated', function () {
        $only = userWithRole('Super Admin');
        $actor = userWithRole('Super Admin', ['is_active' => false]);

        expect(fn () => app(UpdateUser::class)->handle($actor, $only, ['is_active' => false]))->toThrow(LastSuperAdmin::class);
        expect($only->refresh()->is_active)->toBeTrue();
    });

    it('does not count inactive Super Admins', function () {
        $active = userWithRole('Super Admin');
        userWithRole('Super Admin', ['is_active' => false]);
        $actor = userWithRole('Super Admin', ['is_active' => false]);

        expect(fn () => app(DeleteUser::class)->handle($actor, $active))->toThrow(LastSuperAdmin::class);
    });

    it('can be demoted or deleted while another active Super Admin remains', function () {
        $first = userWithRole('Super Admin');
        $second = userWithRole('Super Admin');
        $browser = signedIn($second);

        $browser->json('PATCH', "/api/admin/v1/users/{$first->id}", ['roles' => [roleId('Admin')]])->assertOk();
        expect($first->refresh()->hasRole('Admin'))->toBeTrue();

        $third = userWithRole('Super Admin');
        $browser->json('DELETE', "/api/admin/v1/users/{$third->id}")->assertNoContent();
    });

    it('lets an active Super Admin deactivate another one', function () {
        $target = userWithRole('Super Admin');
        $actor = userWithRole('Super Admin');

        signedIn($actor)->json('PATCH', "/api/admin/v1/users/{$target->id}", ['is_active' => false])->assertOk();

        expect($target->refresh()->is_active)->toBeFalse();
    });
});

describe('immediate effect', function () {
    it('signs a deactivated user out on their next request', function () {
        $editor = userWithRole('Editor', ['is_active' => true]);
        $editorBrowser = signedIn($editor, confirmed: false);
        $editorBrowser->json('GET', '/api/admin/v1/me')->assertOk();

        signedIn(userWithRole('Admin'))->json('PATCH', "/api/admin/v1/users/{$editor->id}", ['is_active' => false])->assertOk();

        $editorBrowser->json('GET', '/api/admin/v1/me')->assertUnauthorized();
    });

    it('signs a deleted user out', function () {
        $author = userWithRole('Author');
        $authorBrowser = signedIn($author, confirmed: false);

        signedIn(userWithRole('Admin'))->json('DELETE', "/api/admin/v1/users/{$author->id}")->assertNoContent();

        $authorBrowser->json('GET', '/api/admin/v1/me')->assertUnauthorized();
    });

    it('applies a role change to the next request even without ending sessions', function () {
        $admin = userWithRole('Admin');
        $adminBrowser = signedIn($admin);
        $adminBrowser->json('GET', '/api/admin/v1/users')->assertOk();

        signedIn(userWithRole('Super Admin'))->json('PATCH', "/api/admin/v1/users/{$admin->id}", ['roles' => [roleId('Author')]])->assertOk();

        // With the array session driver the session survives, but permissions are read from the
        // database on every request, so the demotion applies immediately.
        $adminBrowser->json('GET', '/api/admin/v1/users')->assertForbidden();
    });
});
