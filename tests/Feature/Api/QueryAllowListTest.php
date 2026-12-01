<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => seedRoles());

it('rejects unknown filter, sort and include names with 400 invalid_query', function (string $uri, array $query, string $mentions) {
    $response = signedIn(userWithRole('Admin'))->json('GET', $uri, $query);

    $response->assertStatus(400)->assertJsonPath('code', 'invalid_query');
    expect($response->json('message'))->toContain($mentions);
})->with([
    'users: unknown filter' => ['/api/admin/v1/users', ['filter' => ['password' => 'x']], 'password'],
    'users: unknown sort' => ['/api/admin/v1/users', ['sort' => 'password'], 'password'],
    'users: unknown include' => ['/api/admin/v1/users', ['include' => 'tokens'], 'tokens'],
    'roles: unknown filter' => ['/api/admin/v1/roles', ['filter' => ['guard_name' => 'web']], 'guard_name'],
    'roles: unknown sort' => ['/api/admin/v1/roles', ['sort' => 'guard_name'], 'guard_name'],
    'roles: unknown include' => ['/api/admin/v1/roles', ['include' => 'users'], 'users'],
]);

it('accepts the allowed names', function () {
    $browser = signedIn(userWithRole('Admin'));

    $browser->json('GET', '/api/admin/v1/users', [
        'filter' => ['search' => 'a', 'is_active' => true],
        'sort' => '-last_login_at',
    ])->assertOk();

    $browser->json('GET', '/api/admin/v1/roles', ['filter' => ['search' => 'a'], 'sort' => 'name'])->assertOk();
});

it('treats a search containing commas as one text', function () {
    $browser = signedIn(userWithRole('Admin'));
    userWithRole('Author', ['name' => 'Smith, Jane']);

    expect($browser->json('GET', '/api/admin/v1/users', ['filter' => ['search' => 'Smith, Jane']])->json('data.*.name'))
        ->toBe(['Smith, Jane']);
});
