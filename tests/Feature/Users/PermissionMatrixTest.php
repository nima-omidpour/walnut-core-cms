<?php

use App\Core\Content\Models\Entry;
use App\Core\Content\Models\Revision;
use App\Core\Content\Models\Taxonomy;
use App\Core\Content\Models\Term;
use App\Core\Users\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;
use Tests\Support\PermissionMatrix;

uses(RefreshDatabase::class);

beforeEach(fn () => seedRoles());

/**
 * @return list<LaravelRoute>
 */
function adminApiRoutes(): array
{
    return array_values(array_filter(
        Route::getRoutes()->getRoutes(),
        fn (LaravelRoute $route): bool => str_starts_with($route->uri(), 'api/admin/v1/'),
    ));
}

it('has a matrix entry for every /api/admin/v1 route', function () {
    $matrix = array_keys(PermissionMatrix::routes());
    $open = PermissionMatrix::openToSignedInUsers();
    $missing = [];

    foreach (adminApiRoutes() as $route) {
        $name = $route->getName();

        if ($name === null) {
            $missing[] = $route->methods()[0].' '.$route->uri().' (route has no name)';
        } elseif (! in_array($name, $matrix, true) && ! in_array($name, $open, true)) {
            $missing[] = $name;
        }
    }

    expect($missing)->toBe([], 'Add these routes to tests/Support/PermissionMatrix.php with the permission that protects them.');
});

it('has no matrix entry for a route that no longer exists', function () {
    $existing = array_map(fn (LaravelRoute $route) => $route->getName(), adminApiRoutes());
    $known = [...array_keys(PermissionMatrix::routes()), ...PermissionMatrix::openToSignedInUsers()];

    expect(array_values(array_diff($known, $existing)))->toBe([]);
});

it('protects every route with a can: policy middleware, or authenticates it only', function () {
    $unprotected = [];

    foreach (adminApiRoutes() as $route) {
        if (in_array($route->getName(), PermissionMatrix::openToSignedInUsers(), true)) {
            continue;
        }

        $hasPolicy = collect($route->gatherMiddleware())->contains(fn ($m) => is_string($m) && str_starts_with($m, 'can:'));

        if (! $hasPolicy) {
            $unprotected[] = $route->getName();
        }
    }

    expect($unprotected)->toBe([]);
});

it('requires authentication on every route', function () {
    foreach (adminApiRoutes() as $route) {
        expect(collect($route->gatherMiddleware())->contains(fn ($m) => is_string($m) && str_starts_with($m, 'auth')))
            ->toBeTrue("{$route->getName()} is not behind auth middleware");
    }
});

/**
 * @param  array{uri: string}  $entry
 */
function matrixUri(array $entry, User $subject, Role $role, Entry $content): string
{
    // A custom taxonomy, so deleting it is allowed (built-in ones answer 422).
    $taxonomy = Taxonomy::factory()->hierarchical()->create();
    $term = Term::factory()->create(['taxonomy_id' => $taxonomy->id]);

    $revision = Revision::query()->create([
        'entry_id' => $content->id,
        'snapshot' => ['title' => $content->title, 'slug' => $content->slug, 'content' => [], 'terms' => []],
        'created_at' => now(),
    ]);

    return str_replace(
        ['{user}', '{role}', '{entry}', '{taxonomy}', '{term}', '{revision}'],
        [(string) $subject->id, (string) $role->id, (string) $content->id, (string) $taxonomy->id, (string) $term->id, (string) $revision->id],
        $entry['uri'],
    );
}

describe('each route', function () {
    foreach (PermissionMatrix::routes() as $name => $entry) {
        it("$name: 401 for guests", function () use ($entry) {
            $subject = userWithRole('Author');
            $role = Role::query()->where('name', 'Author')->sole();
            $content = Entry::factory()->for($subject, 'author')->create();

            browser()->json($entry['method'], matrixUri($entry, $subject, $role, $content), $entry['body'])->assertUnauthorized();
        });

        it("$name: 403 for a signed-in user without {$entry['permission']}", function () use ($entry) {
            $subject = userWithRole('Author');
            $role = Role::query()->where('name', 'Author')->sole();
            $actor = User::factory()->create();   // no roles, no permissions
            // Their own entry, so only the missing permission can be the reason for the 403.
            $content = Entry::factory()->for($actor, 'author')->create();

            signedIn($actor)->json($entry['method'], matrixUri($entry, $subject, $role, $content), $entry['body'])->assertForbidden();
        });

        it("$name: allowed with only {$entry['permission']}", function () use ($entry) {
            $subject = userWithRole('Author');
            // A plain custom role as the target, so no rule about system roles gets in the way.
            $role = Role::query()->create(['name' => 'Subject', 'guard_name' => 'web', 'level' => 10, 'is_system' => false]);
            $actor = User::factory()->create();
            $actor->givePermissionTo(Permission::findByName($entry['permission'], 'web'));
            // A rank above the target, but with no permission besides the one under test.
            $actor->assignRole(Role::query()->create(['name' => 'Matrix', 'guard_name' => 'web', 'level' => 90, 'is_system' => false]));
            $content = Entry::factory()->for($actor, 'author')->create();

            $status = signedIn($actor)->json($entry['method'], matrixUri($entry, $subject, $role, $content), $entry['body'])->status();

            // Past authentication, the permission check and password confirmation. It may still
            // fail validation (422) for the empty body, which is fine here.
            expect($status)->not->toBe(401)->and($status)->not->toBe(403)->and($status)->not->toBe(423);
        });
    }
});
