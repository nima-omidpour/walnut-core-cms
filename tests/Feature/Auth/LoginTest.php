<?php

use App\Core\Auth\Support\AuthActivity;
use App\Core\Modules\PermissionRegistry;
use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

/**
 * @return list<string>
 */
function authEvents(): array
{
    return Activity::query()->where('log_name', AuthActivity::LOG_NAME)->orderBy('id')->pluck('event')->all();
}

it('logs in with email and returns the user', function () {
    $user = User::factory()->create(['email' => 'admin@example.com']);

    browser()->login('Admin@Example.com', UserFactory::PASSWORD)
        ->assertOk()
        ->assertJsonPath('data.id', $user->id)
        ->assertJsonPath('data.email', 'admin@example.com')
        ->assertJsonMissingPath('data.password');
});

it('logs in with a mobile number in any common format', function (string $typed) {
    User::factory()->withMobile('09121234567')->create();

    browser()->login($typed, UserFactory::PASSWORD)->assertOk()->assertJsonPath('data.mobile', '09121234567');
})->with([
    'local' => '09121234567',
    'international' => '+98 912 123 4567',
    '0098 prefix' => '00989121234567',
    'persian digits' => '۰۹۱۲۱۲۳۴۵۶۷',
    'dashes' => '0912-123-4567',
]);

it('gives the same response for a wrong password and an unknown account', function () {
    User::factory()->create(['email' => 'admin@example.com']);

    $wrongPassword = browser()->login('admin@example.com', 'not-the-password');
    $unknownUser = browser()->login('nobody@example.com', 'not-the-password');
    $unknownMobile = browser()->login('09350000000', 'not-the-password');

    $wrongPassword->assertStatus(422);
    expect($unknownUser->status())->toBe(422)
        ->and($unknownUser->json())->toBe($wrongPassword->json())
        ->and($unknownMobile->json())->toBe($wrongPassword->json());
});

it('validates the login request', function () {
    browser()->json('POST', '/admin/login', [])->assertStatus(422)->assertJsonValidationErrors(['login', 'password']);
});

it('regenerates the session ID on login', function () {
    $user = User::factory()->create();
    $browser = browser();

    $browser->json('GET', '/sanctum/csrf-cookie')->assertNoContent();
    $before = $browser->sessionId();

    $browser->login($user->email, UserFactory::PASSWORD)->assertOk();

    expect($before)->not->toBeNull()
        ->and($browser->sessionId())->not->toBeNull()
        ->and($browser->sessionId())->not->toBe($before);
});

it('keeps the user signed in across requests through the session cookie', function () {
    $user = User::factory()->create();
    $browser = browser();
    $browser->login($user->email, UserFactory::PASSWORD)->assertOk();

    $browser->json('GET', '/api/admin/v1/me')->assertOk()->assertJsonPath('data.id', $user->id);
});

it('does not set a remember-me cookie', function () {
    $user = User::factory()->create();

    $response = browser()->login($user->email, UserFactory::PASSWORD)->assertOk();

    $names = array_map(fn ($cookie) => $cookie->getName(), $response->headers->getCookies());
    expect(array_filter($names, fn (string $name) => str_starts_with($name, 'remember_')))->toBe([]);
});

it('records the last login time and IP', function () {
    $user = User::factory()->create(['last_login_at' => null]);

    browser()->login($user->email, UserFactory::PASSWORD)->assertOk();

    $user->refresh();
    expect($user->last_login_at)->not->toBeNull()
        ->and($user->last_login_ip)->toBe('127.0.0.1');
});

it('ends the session on logout', function () {
    $user = User::factory()->create();
    $browser = browser();
    $browser->login($user->email, UserFactory::PASSWORD)->assertOk();

    $browser->json('POST', '/admin/logout')->assertNoContent();

    $browser->json('GET', '/api/admin/v1/me')->assertUnauthorized();
});

it('rejects /me without a session', function () {
    browser()->json('GET', '/api/admin/v1/me')->assertUnauthorized();
});

it('returns the permissions the user holds in /me', function () {
    app(PermissionRegistry::class)->register('Blog', ['blog.view', 'blog.edit']);
    Gate::define('blog.view', fn () => true);
    $user = User::factory()->create();
    $browser = browser();
    $browser->login($user->email, UserFactory::PASSWORD);

    $browser->json('GET', '/api/admin/v1/me')->assertOk()->assertJsonPath('data.permissions', ['blog.view']);
});

it('writes logins, failures and logouts to the activity log without passwords', function () {
    $user = User::factory()->create();
    $browser = browser();

    $browser->login($user->email, 'wrong-password-123');
    $browser->login($user->email, UserFactory::PASSWORD);
    $browser->json('POST', '/admin/logout');

    expect(authEvents())->toBe([AuthActivity::LOGIN_FAILED, AuthActivity::LOGIN, AuthActivity::LOGOUT]);

    $login = Activity::query()->where('event', AuthActivity::LOGIN)->sole();
    expect($login->causer_id)->toBe($user->id)
        ->and($login->properties['ip'])->toBe('127.0.0.1');

    $all = Activity::query()->get()->toJson();
    expect($all)->not->toContain('wrong-password-123')
        ->and($all)->not->toContain(UserFactory::PASSWORD);
});
