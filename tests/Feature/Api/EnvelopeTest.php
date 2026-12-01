<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => seedRoles());

it('wraps a single resource in data', function () {
    $admin = userWithRole('Admin');

    $response = signedIn($admin)->json('GET', "/api/admin/v1/users/{$admin->id}")->assertOk();

    expect(array_keys($response->json()))->toBe(['data'])
        ->and($response->json('data.id'))->toBe($admin->id);
});

it('returns a page as data, meta and links', function () {
    $browser = signedIn(userWithRole('Admin'));
    User::factory()->count(4)->create(['name' => 'Sample Person']);

    $response = $browser->json('GET', '/api/admin/v1/users', [
        'filter' => ['search' => 'Sample'],
        'sort' => '-created_at',
        'page' => ['size' => 2, 'number' => 1],
    ])->assertOk();

    expect(array_keys($response->json()))->toBe(['data', 'meta', 'links'])
        ->and($response->json('meta'))->toBe(['current_page' => 1, 'per_page' => 2, 'total' => 4, 'last_page' => 2])
        ->and(array_keys($response->json('links')))->toBe(['prev', 'next'])
        ->and($response->json('links.prev'))->toBeNull()
        ->and($response->json('data'))->toHaveCount(2);

    // The next link keeps the filter, sort and page size.
    parse_str((string) parse_url((string) $response->json('links.next'), PHP_URL_QUERY), $next);
    expect($next['page'])->toBe(['size' => '2', 'number' => '2'])
        ->and($next['filter'])->toBe(['search' => 'Sample'])
        ->and($next['sort'])->toBe('-created_at');
});

it('follows the next link to the last page', function () {
    $browser = signedIn(userWithRole('Admin'));
    User::factory()->count(4)->create(['name' => 'Sample Person']);

    $first = $browser->json('GET', '/api/admin/v1/users', ['filter' => ['search' => 'Sample'], 'page' => ['size' => 3]]);
    $url = (string) $first->json('links.next');
    parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

    $last = $browser->json('GET', '/api/admin/v1/users', $query)->assertOk();

    expect($last->json('meta.current_page'))->toBe(2)
        ->and($last->json('data'))->toHaveCount(1)
        ->and($last->json('links.next'))->toBeNull()
        ->and($last->json('links.prev'))->not->toBeNull();
});

it('uses 25 items per page by default and allows at most 100', function () {
    $browser = signedIn(userWithRole('Admin'));

    expect($browser->json('GET', '/api/admin/v1/users')->json('meta.per_page'))->toBe(25);

    $browser->json('GET', '/api/admin/v1/users', ['page' => ['size' => 101]])
        ->assertStatus(422)->assertJsonPath('code', 'validation_failed');
});
