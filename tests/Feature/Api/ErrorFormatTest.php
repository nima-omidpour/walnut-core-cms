<?php

use App\Core\Api\AdminApi;
use App\Core\Users\Models\Role;
use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;

uses(RefreshDatabase::class);

beforeEach(fn () => seedRoles());

/**
 * @param  TestResponse<Response>  $response
 */
function expectApiError(TestResponse $response, int $status, string $code): void
{
    $response->assertStatus($status)->assertJsonPath('code', $code);

    expect($response->json('message'))->toBeString()
        ->and($response->json('message'))->not->toBe('');
}

it('answers 401 with code unauthenticated', function () {
    expectApiError(browser()->json('GET', '/api/admin/v1/users'), 401, 'unauthenticated');
});

it('answers 403 with code forbidden', function () {
    expectApiError(signedIn(userWithRole('Editor'))->json('GET', '/api/admin/v1/users'), 403, 'forbidden');
});

it('answers 404 with code not_found, without naming model classes', function () {
    $browser = signedIn(userWithRole('Admin'));

    $missingRecord = $browser->json('GET', '/api/admin/v1/users/999999');
    $missingRoute = $browser->json('GET', '/api/admin/v1/does-not-exist');

    expectApiError($missingRecord, 404, 'not_found');
    expectApiError($missingRoute, 404, 'not_found');
    expect($missingRecord->getContent())->not->toContain('App\\')
        ->and($missingRecord->getContent())->not->toContain('User');
});

it('answers 405 with code method_not_allowed', function () {
    expectApiError(signedIn(userWithRole('Admin'))->json('DELETE', '/api/admin/v1/permissions'), 405, 'method_not_allowed');
});

it('answers 409 with code edit_conflict when someone else saved first', function () {
    $user = userWithRole('Author');
    $browser = signedIn(userWithRole('Admin'));
    $loaded = $browser->json('GET', "/api/admin/v1/users/{$user->id}")->json('data.updated_at');

    // Someone else saves a little later.
    $this->travel(5)->seconds();
    $user->forceFill(['name' => 'Changed elsewhere'])->save();

    $conflict = $browser->json('PATCH', "/api/admin/v1/users/{$user->id}", ['name' => 'Mine', 'updated_at' => $loaded]);

    expectApiError($conflict, 409, 'edit_conflict');
    expect($conflict->json('current_updated_at'))->toBe($user->refresh()->updated_at?->toIso8601String())
        ->and($user->name)->toBe('Changed elsewhere');

    // With the current timestamp the save goes through.
    $browser->json('PATCH', "/api/admin/v1/users/{$user->id}", ['name' => 'Mine', 'updated_at' => $conflict->json('current_updated_at')])
        ->assertOk()->assertJsonPath('data.name', 'Mine');
});

it('detects edit conflicts on roles too', function () {
    $role = Role::query()->create(['name' => 'Reviewer', 'guard_name' => 'web', 'level' => 10, 'is_system' => false]);
    $stale = $role->updated_at?->toIso8601String();
    $this->travel(5)->seconds();
    $role->forceFill(['name' => 'Renamed elsewhere'])->save();

    expectApiError(
        signedIn(userWithRole('Admin'))->json('PATCH', "/api/admin/v1/roles/{$role->id}", ['name' => 'Mine', 'updated_at' => $stale]),
        409,
        'edit_conflict',
    );
});

it('answers 419 with code csrf_token_mismatch when the CSRF token is missing', function () {
    $user = User::factory()->create();
    // CSRF checks are skipped while the environment is "testing"; switch it for this test.
    app()->instance('env', 'local');

    expectApiError(browser()->login($user->email, UserFactory::PASSWORD), 419, 'csrf_token_mismatch');
});

it('answers 422 with code validation_failed and field errors', function () {
    $response = signedIn(userWithRole('Admin'))->json('POST', '/api/admin/v1/users', ['email' => 'not-an-email']);

    expectApiError($response, 422, 'validation_failed');
    expect(array_keys($response->json('errors')))->toContain('name', 'email', 'password', 'roles');
});

it('answers 423 with code password_confirmation_required', function () {
    expectApiError(
        signedIn(userWithRole('Admin'), confirmed: false)->json('POST', '/api/admin/v1/users', []),
        423,
        'password_confirmation_required',
    );
});

it('answers 429 with code too_many_requests and Retry-After on the admin API', function () {
    RateLimiter::for(AdminApi::RATE_LIMITER, fn () => Limit::perMinute(2));
    $browser = signedIn(userWithRole('Admin'));

    $browser->json('GET', '/api/admin/v1/users')->assertOk();
    $browser->json('GET', '/api/admin/v1/users')->assertOk();
    $limited = $browser->json('GET', '/api/admin/v1/users');

    expectApiError($limited, 429, 'too_many_requests');
    $limited->assertHeader('Retry-After');
});

it('answers 429 with the same code on throttled auth endpoints', function () {
    foreach (range(1, 5) as $i) {
        browser()->json('POST', '/admin/forgot-password', ['email' => "user{$i}@example.com"])->assertOk();
    }

    $limited = browser()->json('POST', '/admin/forgot-password', ['email' => 'user6@example.com']);

    expectApiError($limited, 429, 'too_many_requests');
    $limited->assertHeader('Retry-After');
});

it('uses the same format for session expiry', function () {
    // A one-minute absolute timeout, so the session store's own idle expiry does not interfere.
    config(['walnut.auth.absolute_timeout' => 1]);
    $browser = signedIn(userWithRole('Admin'), confirmed: false);
    $this->travel(2)->minutes();

    expectApiError($browser->json('GET', '/api/admin/v1/me'), 401, 'session_expired');
});
