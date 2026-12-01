<?php

use App\Core\Auth\Notifications\PasswordChangedNotification;
use App\Core\Users\Models\Role;
use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\Support\Browser;

uses(RefreshDatabase::class);

beforeEach(function () {
    seedRoles();
    Notification::fake();
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function newUserPayload(array $overrides = []): array
{
    return [
        'name' => 'Sara Ahmadi',
        'email' => 'Sara@Example.com',
        'mobile' => '+98 912 555 0101',
        'password' => 'a-long-enough-passphrase',
        'roles' => [Role::query()->where('name', 'Editor')->value('id')],
        ...$overrides,
    ];
}

function adminBrowser(): Browser
{
    return signedIn(userWithRole('Admin'));
}

describe('listing', function () {
    it('lists users with their roles', function () {
        $browser = adminBrowser();
        userWithRole('Editor', ['name' => 'Editor One']);

        $response = $browser->json('GET', '/api/admin/v1/users')->assertOk();

        expect($response->json('data'))->toHaveCount(2)
            ->and($response->json('meta.total'))->toBe(2)
            ->and($response->json('data.0'))->toHaveKeys(['id', 'name', 'email', 'mobile', 'locale', 'is_active', 'roles', 'last_login_at', 'created_at'])
            ->and(json_encode($response->json()))->not->toContain('password')
            ->and(json_encode($response->json()))->not->toContain('remember_token');
    });

    it('paginates', function () {
        $browser = adminBrowser();
        User::factory()->count(9)->create();

        $first = $browser->json('GET', '/api/admin/v1/users', ['page' => ['size' => 4, 'number' => 1]])->assertOk();
        $last = $browser->json('GET', '/api/admin/v1/users', ['page' => ['size' => 4, 'number' => 3]])->assertOk();

        expect($first->json('data'))->toHaveCount(4)
            ->and($first->json('meta.total'))->toBe(10)
            ->and($first->json('meta.last_page'))->toBe(3)
            ->and($last->json('data'))->toHaveCount(2)
            ->and($first->json('links.next'))->not->toBeNull();
    });

    it('filters by search text, role and status', function () {
        $browser = adminBrowser();
        $ali = userWithRole('Editor', ['name' => 'Ali Reza', 'email' => 'ali@example.com', 'mobile' => '09121110000']);
        userWithRole('Author', ['name' => 'Bahar', 'email' => 'bahar@example.com', 'is_active' => false]);
        $editorId = Role::query()->where('name', 'Editor')->value('id');

        $byName = $browser->json('GET', '/api/admin/v1/users', ['filter' => ['search' => 'reza']]);
        $byMobile = $browser->json('GET', '/api/admin/v1/users', ['filter' => ['search' => '0912111']]);
        $byRole = $browser->json('GET', '/api/admin/v1/users', ['filter' => ['role' => $editorId]]);
        $inactive = $browser->json('GET', '/api/admin/v1/users', ['filter' => ['is_active' => false]]);

        expect($byName->json('data.*.id'))->toBe([$ali->id])
            ->and($byMobile->json('data.*.id'))->toBe([$ali->id])
            ->and($byRole->json('data.*.id'))->toBe([$ali->id])
            ->and($inactive->json('data.*.name'))->toBe(['Bahar']);
    });

    it('treats % and _ in the search as plain text', function () {
        $browser = adminBrowser();
        userWithRole('Editor', ['name' => 'Plain Name']);

        $response = $browser->json('GET', '/api/admin/v1/users', ['filter' => ['search' => '%']])->assertOk();

        expect($response->json('data'))->toBe([]);
    });

    it('sorts by an allowed column and rejects others', function () {
        $browser = adminBrowser();
        userWithRole('Editor', ['name' => 'Zed']);
        userWithRole('Editor', ['name' => 'Aaron']);

        $asc = $browser->json('GET', '/api/admin/v1/users', ['sort' => 'name', 'filter' => ['role' => Role::query()->where('name', 'Editor')->value('id')]]);
        $desc = $browser->json('GET', '/api/admin/v1/users', ['sort' => '-name', 'filter' => ['role' => Role::query()->where('name', 'Editor')->value('id')]]);

        expect($asc->json('data.*.name'))->toBe(['Aaron', 'Zed'])
            ->and($desc->json('data.*.name'))->toBe(['Zed', 'Aaron']);

        $browser->json('GET', '/api/admin/v1/users', ['sort' => 'password'])->assertStatus(400)->assertJsonPath('code', 'invalid_query');
    });

    it('validates paging', function () {
        adminBrowser()->json('GET', '/api/admin/v1/users', ['page' => ['size' => 500]])
            ->assertStatus(422)->assertJsonValidationErrors('page.size');
    });
});

describe('create', function () {
    it('creates a user, normalising email and mobile', function () {
        $response = adminBrowser()->json('POST', '/api/admin/v1/users', newUserPayload())->assertCreated();

        $user = User::query()->where('email', 'sara@example.com')->sole();
        expect($response->json('data.email'))->toBe('sara@example.com')
            ->and($response->json('data.mobile'))->toBe('09125550101')
            ->and($response->json('data.is_active'))->toBeTrue()
            ->and($response->json('data.locale'))->toBe('fa')
            ->and($response->json('data.roles.0.name'))->toBe('Editor')
            ->and(Hash::check('a-long-enough-passphrase', $user->password))->toBeTrue()
            ->and($user->hasRole('Editor'))->toBeTrue();
    });

    it('validates the input', function (array $overrides, string $field) {
        adminBrowser()->json('POST', '/api/admin/v1/users', newUserPayload($overrides))
            ->assertStatus(422)->assertJsonValidationErrors($field);
    })->with([
        'missing name' => [['name' => ''], 'name'],
        'bad email' => [['email' => 'not-an-email'], 'email'],
        'bad mobile' => [['mobile' => '12345'], 'mobile'],
        'short password' => [['password' => 'short'], 'password'],
        'common password' => [['password' => 'password1234'], 'password'],
        'no roles' => [['roles' => []], 'roles'],
        'unknown role' => [['roles' => [9999]], 'roles.0'],
        'bad locale' => [['locale' => 'xx'], 'locale'],
    ]);

    it('rejects a duplicate email or mobile', function () {
        $browser = adminBrowser();
        User::factory()->withMobile('09125550101')->create(['email' => 'sara@example.com']);

        $browser->json('POST', '/api/admin/v1/users', newUserPayload())
            ->assertStatus(422)->assertJsonValidationErrors(['email', 'mobile']);
    });

    it('ignores fields it does not know, such as is_admin', function () {
        $response = adminBrowser()->json('POST', '/api/admin/v1/users', newUserPayload(['is_admin' => true, 'id' => 999]))->assertCreated();

        expect($response->json('data.id'))->not->toBe(999);
    });
});

describe('show, update and delete', function () {
    it('shows one user', function () {
        $user = userWithRole('Author', ['name' => 'Nasrin']);

        adminBrowser()->json('GET', "/api/admin/v1/users/{$user->id}")
            ->assertOk()->assertJsonPath('data.name', 'Nasrin')->assertJsonPath('data.roles.0.name', 'Author');
    });

    it('returns 404 for an unknown user', function () {
        adminBrowser()->json('GET', '/api/admin/v1/users/99999')->assertNotFound();
    });

    it('updates only the fields that are sent', function () {
        $user = userWithRole('Author', ['name' => 'Old Name', 'email' => 'old@example.com']);

        adminBrowser()->json('PATCH', "/api/admin/v1/users/{$user->id}", ['name' => 'New Name', 'mobile' => '0912 000 1111'])
            ->assertOk()->assertJsonPath('data.name', 'New Name')->assertJsonPath('data.mobile', '09120001111');

        $user->refresh();
        expect($user->email)->toBe('old@example.com')->and($user->hasRole('Author'))->toBeTrue();
    });

    it('allows keeping the same email and mobile', function () {
        $user = userWithRole('Author', ['email' => 'keep@example.com', 'mobile' => '09120001111']);

        adminBrowser()->json('PATCH', "/api/admin/v1/users/{$user->id}", ['email' => 'KEEP@example.com', 'mobile' => '09120001111'])->assertOk();
    });

    it('rejects an email already used by another user', function () {
        User::factory()->create(['email' => 'taken@example.com']);
        $user = userWithRole('Author');

        adminBrowser()->json('PATCH', "/api/admin/v1/users/{$user->id}", ['email' => 'taken@example.com'])
            ->assertStatus(422)->assertJsonValidationErrors('email');
    });

    it('changes a password under the policy and emails the owner', function () {
        $user = userWithRole('Author');
        $browser = adminBrowser();

        $browser->json('PATCH', "/api/admin/v1/users/{$user->id}", ['password' => 'short'])
            ->assertStatus(422)->assertJsonValidationErrors('password');

        $browser->json('PATCH', "/api/admin/v1/users/{$user->id}", ['password' => 'a-brand-new-passphrase'])->assertOk();

        expect(Hash::check('a-brand-new-passphrase', $user->refresh()->password))->toBeTrue();
        Notification::assertSentTo($user, PasswordChangedNotification::class);
    });

    it('changes roles and ends the user\'s sessions', function () {
        config(['session.driver' => 'database']);
        $user = userWithRole('Author');
        DB::table('sessions')->insert(['id' => 'sess-1', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
        $editorId = Role::query()->where('name', 'Editor')->value('id');

        adminBrowser()->json('PATCH', "/api/admin/v1/users/{$user->id}", ['roles' => [$editorId]])
            ->assertOk()->assertJsonPath('data.roles.0.name', 'Editor');

        expect($user->refresh()->hasRole('Editor'))->toBeTrue()->and($user->hasRole('Author'))->toBeFalse()
            ->and(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(0);
    });

    it('does not touch sessions when nothing sensitive changed', function () {
        config(['session.driver' => 'database']);
        $user = userWithRole('Author');
        DB::table('sessions')->insert(['id' => 'sess-1', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);

        adminBrowser()->json('PATCH', "/api/admin/v1/users/{$user->id}", ['name' => 'Renamed'])->assertOk();

        expect(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(1);
    });

    it('deactivates a user, who then cannot sign in', function () {
        $user = userWithRole('Editor');

        adminBrowser()->json('PATCH', "/api/admin/v1/users/{$user->id}", ['is_active' => false])
            ->assertOk()->assertJsonPath('data.is_active', false);

        browser()->login($user->email, UserFactory::PASSWORD)->assertStatus(422);
    });

    it('deletes a user', function () {
        $user = userWithRole('Author');

        adminBrowser()->json('DELETE', "/api/admin/v1/users/{$user->id}")->assertNoContent();

        expect(User::query()->whereKey($user->id)->exists())->toBeFalse()
            ->and(DB::table('model_has_roles')->where('model_id', $user->id)->count())->toBe(0);
    });
});

describe('access', function () {
    it('answers 401 to guests', function () {
        browser()->json('GET', '/api/admin/v1/users')->assertUnauthorized();
        browser()->json('POST', '/api/admin/v1/users', newUserPayload())->assertUnauthorized();
    });

    it('answers 403 to users without the permission', function (string $role) {
        $browser = signedIn(userWithRole($role));
        $other = userWithRole('Author');

        $browser->json('GET', '/api/admin/v1/users')->assertForbidden();
        $browser->json('GET', "/api/admin/v1/users/{$other->id}")->assertForbidden();
        $browser->json('POST', '/api/admin/v1/users', newUserPayload())->assertForbidden();
        $browser->json('PATCH', "/api/admin/v1/users/{$other->id}", ['name' => 'x'])->assertForbidden();
        $browser->json('DELETE', "/api/admin/v1/users/{$other->id}")->assertForbidden();
    })->with(['Editor', 'Author']);

    it('asks for the password again before changes (423), after the permission check', function () {
        $user = userWithRole('Author');
        $browser = signedIn(userWithRole('Admin'), confirmed: false);

        $browser->json('GET', '/api/admin/v1/users')->assertOk();
        $browser->json('POST', '/api/admin/v1/users', newUserPayload())->assertStatus(423);
        $browser->json('PATCH', "/api/admin/v1/users/{$user->id}", ['name' => 'x'])->assertStatus(423);
        $browser->json('DELETE', "/api/admin/v1/users/{$user->id}")->assertStatus(423);

        // A user without the permission still gets 403, not a hint about confirmation.
        $editor = signedIn(userWithRole('Editor'), confirmed: false);
        $editor->json('POST', '/api/admin/v1/users', newUserPayload())->assertForbidden();
    });
});
