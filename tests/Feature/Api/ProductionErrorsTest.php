<?php

use App\Core\Api\AdminApi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;

uses(RefreshDatabase::class);

beforeEach(function () {
    seedRoles();
    config(['app.debug' => false]);

    AdminApi::routes(function (): void {
        Route::get('test-explode', function () {
            throw new RuntimeException('SQLSTATE[HY000] secret-db-password in /var/www/app/Secret.php');
        });
    });
});

/**
 * @param  TestResponse<Response>  $response
 */
function expectNoLeak(TestResponse $response): void
{
    $body = (string) $response->getContent();
    $json = $response->json();

    expect($json)->toBeArray()
        ->and(array_keys($json))->not->toContain('trace')
        ->and(array_keys($json))->not->toContain('file')
        ->and(array_keys($json))->not->toContain('line')
        ->and(array_keys($json))->not->toContain('exception')
        ->and(array_keys($json))->not->toContain('debug')
        ->and($body)->not->toContain('secret-db-password')
        ->and($body)->not->toContain('SQLSTATE')
        ->and($body)->not->toContain('/var/www')
        ->and($body)->not->toContain('vendor/')
        ->and($body)->not->toContain('#0 ');
}

it('hides the cause of a server error', function () {
    $response = signedIn(userWithRole('Admin'))->json('GET', '/api/admin/v1/test-explode');

    $response->assertStatus(500)->assertJsonPath('code', 'server_error');
    expectNoLeak($response);
});

it('leaks nothing in any error with APP_DEBUG=false', function () {
    $admin = signedIn(userWithRole('Admin'));

    $responses = [
        browser()->json('GET', '/api/admin/v1/users'),                          // 401
        signedIn(userWithRole('Editor'))->json('GET', '/api/admin/v1/users'),   // 403
        $admin->json('GET', '/api/admin/v1/users/999999'),                      // 404
        $admin->json('DELETE', '/api/admin/v1/permissions'),                    // 405
        $admin->json('POST', '/api/admin/v1/users', []),                        // 422
        $admin->json('GET', '/api/admin/v1/users', ['sort' => 'nope']),         // 400
        $admin->json('GET', '/api/admin/v1/test-explode'),                      // 500
    ];

    foreach ($responses as $response) {
        expectNoLeak($response);
    }
});

it('adds debug details only when APP_DEBUG is on', function () {
    config(['app.debug' => true]);

    $response = signedIn(userWithRole('Admin'))->json('GET', '/api/admin/v1/test-explode');

    $response->assertStatus(500)->assertJsonPath('code', 'server_error');
    expect($response->json('debug.exception'))->toBe(RuntimeException::class)
        // The top-level message stays generic even in debug mode.
        ->and($response->json('message'))->not->toContain('secret-db-password');
});
