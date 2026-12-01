<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => seedRoles());

function inProduction(): void
{
    app()->instance('env', 'production');
}

it('refuses the API docs to guests in production', function () {
    inProduction();

    browser()->json('GET', '/docs/api')->assertForbidden();
    browser()->json('GET', '/docs/api.json')->assertForbidden();
});

it('refuses the API docs to users without system.api_docs in production', function () {
    $admin = signedIn(userWithRole('Admin'), confirmed: false);
    inProduction();

    $admin->json('GET', '/docs/api')->assertForbidden();
    $admin->json('GET', '/docs/api.json')->assertForbidden();
});

it('serves the OpenAPI document of the admin API to users with system.api_docs', function () {
    $superAdmin = signedIn(userWithRole('Super Admin'), confirmed: false);
    inProduction();

    $spec = $superAdmin->json('GET', '/docs/api.json')->assertOk();

    expect($spec->json('openapi'))->toStartWith('3.')
        ->and(array_keys($spec->json('paths')))->toContain('/users', '/roles', '/me');
});

it('serves the docs page with self-hosted assets only', function () {
    $superAdmin = signedIn(userWithRole('Super Admin'), confirmed: false);
    inProduction();

    $page = $superAdmin->json('GET', '/docs/api')->assertOk();
    $html = (string) $page->getContent();

    expect($html)->toContain('/build/vendor/scalar/standalone.js')
        ->and($html)->not->toContain('cdn.jsdelivr.net')
        ->and($html)->not->toContain('unpkg.com')
        ->and($html)->not->toContain('proxy.scalar.com');
});
