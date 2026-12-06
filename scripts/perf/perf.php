<?php

// Performance harness (task 2.4, docs/07 "Performance targets"). Development only; not in the
// release zip. Run it through scripts/perf/run.sh, which points it at its own SQLite file:
//
//   scripts/perf/run.sh seed              10,000 posts, 300 pages, 250 terms, 500 images, menus
//   scripts/perf/run.sh measure [--cold]  query count, time and repeated SQL per URL
//   scripts/perf/run.sh dump <uri>        every query of one request
//   scripts/perf/run.sh ttfb              real HTTP TTFB through PHP's built-in server
//
// Requests go through the HTTP kernel in one process; scoped services are reset before each, as
// a new PHP-FPM request would start. --cold empties the cache table before every request.

use App\Core\Content\Models\Entry;
use App\Core\Installer\Installation;
use App\Core\Media\Models\MediaLibrary;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$kernel = $app->make(ConsoleKernel::class);
$kernel->bootstrap();

$mode = $argv[1] ?? 'measure';

// `seed` runs migrate:fresh: never against anything but the harness's own database.
$database = (string) config('database.connections.sqlite.database');
if (config('database.default') !== 'sqlite' || ! str_contains(basename($database), 'walnut-perf')) {
    fwrite(STDERR, "Refusing to run: use scripts/perf/run.sh (DB_CONNECTION=sqlite, a walnut-perf database file).\n");
    exit(1);
}

// Treat the app as installed.
$inst = $app->make(Installation::class);
(new ReflectionProperty($inst, 'installed'))->setValue($inst, true);

function blocks(int $i, array $mediaIds): array
{
    $p = fn ($t) => ['id' => bin2hex(random_bytes(4)), 'type' => 'paragraph', 'v' => 1, 'attrs' => ['text' => [['type' => 'text', 'text' => $t]]]];
    $b = [
        ['id' => bin2hex(random_bytes(4)), 'type' => 'heading', 'v' => 1, 'attrs' => ['level' => 2, 'text' => [['type' => 'text', 'text' => "عنوان بخش $i"]]]],
        $p(str_repeat('این یک پاراگراف آزمایشی برای سنجش کارایی است. ', 8)),
        ['id' => bin2hex(random_bytes(4)), 'type' => 'image', 'v' => 1, 'attrs' => ['media_id' => $mediaIds[$i % count($mediaIds)], 'alt' => 'تصویر']],
        $p(str_repeat('متن دوم نوشته با چند جمله برای حجم واقعی. ', 10)),
        ['id' => bin2hex(random_bytes(4)), 'type' => 'image', 'v' => 1, 'attrs' => ['media_id' => $mediaIds[($i + 7) % count($mediaIds)], 'alt' => 'تصویر دوم']],
    ];

    return $b;
}

if ($mode === 'seed') {
    $kernel->call('migrate:fresh', ['--force' => true, '--seed' => true]);
    $now = now()->utc();
    $admin = User::query()->forceCreate(['name' => 'مدیر', 'email' => 'admin@example.test', 'password' => 'password-perf-12', 'is_active' => true, 'locale' => 'fa', 'email_verified_at' => $now]);
    $admin->syncRoles(['Super Admin']);
    $authors = [$admin->id];
    for ($a = 0; $a < 5; $a++) {
        $u = User::query()->forceCreate(['name' => "نویسنده $a", 'email' => "a$a@example.test", 'password' => 'password-perf-12', 'is_active' => true, 'locale' => 'fa']);
        $u->syncRoles(['Author']);
        $authors[] = $u->id;
    }
    $libId = MediaLibrary::default()->id;
    $rows = [];
    for ($m = 1; $m <= 500; $m++) {
        $rows[] = ['model_type' => MediaLibrary::class, 'model_id' => $libId, 'uuid' => (string) Str::uuid(), 'collection_name' => 'default', 'name' => "img$m", 'file_name' => "img$m.jpg", 'mime_type' => 'image/jpeg', 'disk' => 'media', 'conversions_disk' => 'media', 'size' => 100000, 'manipulations' => '[]', 'custom_properties' => '[]', 'generated_conversions' => json_encode(['thumb' => true, 'md' => true, 'lg' => true]), 'responsive_images' => '[]', 'original_name' => "img$m.jpg", 'alt' => "تصویر $m", 'width' => 1920, 'height' => 1080, 'uploaded_by' => $admin->id, 'created_at' => $now, 'updated_at' => $now];
    }
    foreach (array_chunk($rows, 100) as $c) {
        DB::table('media')->insert($c);
    }
    $mediaIds = DB::table('media')->pluck('id')->all();

    $cat = DB::table('taxonomies')->where('key', 'category')->value('id');
    $tag = DB::table('taxonomies')->where('key', 'tag')->value('id');
    $termRows = [];
    for ($t = 1; $t <= 50; $t++) {
        $termRows[] = ['taxonomy_id' => $cat, 'name' => "دسته $t", 'slug' => "cat-$t", 'position' => $t, 'created_at' => $now, 'updated_at' => $now];
    }
    for ($t = 1; $t <= 200; $t++) {
        $termRows[] = ['taxonomy_id' => $tag, 'name' => "برچسب $t", 'slug' => "tag-$t", 'position' => $t, 'created_at' => $now, 'updated_at' => $now];
    }
    DB::table('terms')->insert($termRows);
    $catIds = DB::table('terms')->where('taxonomy_id', $cat)->pluck('id')->all();
    $tagIds = DB::table('terms')->where('taxonomy_id', $tag)->pluck('id')->all();

    $statuses = ['published', 'published', 'published', 'published', 'published', 'published', 'published', 'draft', 'pending', 'scheduled'];
    $entryRows = [];
    for ($i = 1; $i <= 10300; $i++) {
        $isPage = $i > 10000;
        $status = $isPage ? 'published' : $statuses[$i % 10];
        $pub = $status === 'published' ? $now->copy()->subMinutes(10300 - $i) : ($status === 'scheduled' ? $now->copy()->addDays(3) : null);
        $entryRows[] = ['type' => $isPage ? 'page' : 'post', 'locale' => 'fa', 'title' => ($isPage ? 'برگه ' : 'نوشته ').$i, 'slug' => ($isPage ? 'page-' : 'post-').$i, 'status' => $status,
            'content' => json_encode(blocks($i, $mediaIds), JSON_UNESCAPED_UNICODE), 'fields' => json_encode(['featured_image' => $mediaIds[$i % 500]]), 'excerpt' => "خلاصه نوشته $i",
            'author_id' => $authors[$i % count($authors)], 'published_at' => $pub, 'created_at' => $now->copy()->subMinutes(10300 - $i), 'updated_at' => $now->copy()->subMinutes(10300 - $i)];
        if (count($entryRows) === 200) {
            DB::table('entries')->insert($entryRows);
            $entryRows = [];
        }
    }
    if ($entryRows) {
        DB::table('entries')->insert($entryRows);
    }

    $pivot = [];
    foreach (DB::table('entries')->where('type', 'post')->pluck('id') as $id) {
        $pivot[$id.'-'.$catIds[$id % 50]] = ['entry_id' => $id, 'term_id' => $catIds[$id % 50]];
        foreach ([3, 17, 41] as $k) {
            $pivot[$id.'-'.$tagIds[($id * $k) % 200]] = ['entry_id' => $id, 'term_id' => $tagIds[($id * $k) % 200]];
        }
        if (count($pivot) > 500) {
            DB::table('entry_term')->insertOrIgnore(array_values($pivot));
            $pivot = [];
        }
    }
    if ($pivot) {
        DB::table('entry_term')->insertOrIgnore(array_values($pivot));
    }

    $seo = [];
    foreach (DB::table('entries')->where('id', '<=', 3000)->pluck('id') as $id) {
        $seo[] = ['seoable_type' => Entry::class, 'seoable_id' => $id, 'title' => "عنوان سئو $id", 'description' => 'توضیح', 'created_at' => $now, 'updated_at' => $now];
        if (count($seo) === 300) {
            DB::table('seo_meta')->insert($seo);
            $seo = [];
        }
    }
    if ($seo) {
        DB::table('seo_meta')->insert($seo);
    }

    foreach (['primary' => 'منوی اصلی', 'footer' => 'منوی پایین'] as $loc => $name) {
        $menuId = DB::table('menus')->insertGetId(['name' => $name, 'location' => $loc, 'created_at' => $now, 'updated_at' => $now]);
        for ($k = 1; $k <= 8; $k++) {
            $parent = DB::table('menu_items')->insertGetId(['menu_id' => $menuId, 'position' => $k, 'label' => "مورد $k", 'linkable_type' => Entry::class, 'linkable_id' => 10000 + $k, 'created_at' => $now, 'updated_at' => $now]);
            for ($c = 1; $c <= 3; $c++) {
                DB::table('menu_items')->insert(['menu_id' => $menuId, 'parent_id' => $parent, 'position' => $c, 'label' => "زیرمورد $c", 'linkable_type' => Entry::class, 'linkable_id' => $k * 100 + $c, 'created_at' => $now, 'updated_at' => $now]);
            }
        }
    }
    echo "seeded\n";
    exit;
}

function run(string $uri, ?User $user = null): array
{
    global $app;
    $http = $app->make(Kernel::class);
    // Each real request starts with fresh scoped services (settings, media resolver...).
    $app->forgetScopedInstances();
    $queries = [];
    DB::flushQueryLog();
    $listener = function ($q) use (&$queries) {
        $queries[] = [$q->sql, $q->time];
    };
    DB::listen($listener);
    $server = ['HTTP_HOST' => 'localhost:8000', 'HTTPS' => 'off'];
    if ($user !== null) {
        $server['HTTP_REFERER'] = 'http://localhost:8000/admin';
        $server['HTTP_ACCEPT'] = 'application/json';
        $app['auth']->guard('web')->setUser($user);
    }
    $req = Request::create('http://localhost:8000'.$uri, 'GET', [], [], [], $server);
    $t = microtime(true);
    $res = $http->handle($req);
    $ms = (microtime(true) - $t) * 1000;
    $http->terminate($req, $res);
    $app['auth']->forgetGuards();
    $app['db']->getEventDispatcher()?->forget(QueryExecuted::class);
    $norm = [];
    foreach ($queries as [$sql]) {
        $k = preg_replace('/\b\d+\b/', '?', $sql);
        $norm[$k] = ($norm[$k] ?? 0) + 1;
    }
    arsort($norm);
    $dups = array_filter($norm, fn ($n) => $n >= 3);

    return ['status' => $res->getStatusCode(), 'ms' => $ms, 'q' => count($queries), 'dbms' => array_sum(array_column($queries, 1)), 'dups' => $dups, 'queries' => $queries, 'cache' => $res->headers->get('X-Page-Cache')];
}

if ($mode === 'measure') {
    $verbose = in_array('-v', $argv, true);
    $public = ['/', '/blog', '/blog?page=50', '/blog/post-9991', '/page-10005', '/category/cat-7', '/tag/tag-33', '/author/2', '/archive/1405', '/search?q=%D9%86%D9%88%D8%B4%D8%AA%D9%87', '/robots.txt', '/no-such-page'];
    $admin = User::query()->where('email', 'admin@example.test')->first();
    $api = ['/api/admin/v1/entries?filter[type]=post', '/api/admin/v1/entries?filter[type]=post&filter[status]=draft', '/api/admin/v1/entries?filter[type]=post&sort=-published_at', '/api/admin/v1/entries?filter[type]=post&filter[term]=7', '/api/admin/v1/entries?filter[search]=9991', '/api/admin/v1/entries?filter[type]=page', '/api/admin/v1/entries/9991', '/api/admin/v1/taxonomies', '/api/admin/v1/media', '/api/admin/v1/menus', '/api/admin/v1/menus/1', '/api/admin/v1/users', '/api/admin/v1/roles', '/api/admin/v1/dashboard', '/api/admin/v1/redirects', '/api/admin/v1/not-found-log', '/api/admin/v1/settings', '/api/admin/v1/me'];
    // Warm up (view compilation, opcache).
    foreach ($public as $u) {
        run($u);
    }
    foreach ($api as $u) {
        run($u, $admin);
    }
    printf("%-62s %5s %6s %4s %6s  %s\n", 'URL', 'code', 'ms', 'q', 'db ms', 'repeated SQL (>=3x)');
    foreach ([[$public, null], [$api, $admin]] as [$list, $user]) {
        foreach ($list as $u) {
            $best = null;
            for ($i = 0; $i < 3; $i++) {
                if (in_array('--cold', $argv, true)) {
                    DB::table('cache')->delete();
                }
                $r = run($u, $user);
                if ($best === null || $r['ms'] < $best['ms']) {
                    $best = $r;
                }
            }
            $d = $best['dups'] ? implode(' | ', array_map(fn ($k, $n) => $n.'x '.substr($k, 0, 90), array_keys($best['dups']), $best['dups'])) : '';
            printf("%-62s %5d %6.1f %4d %6.1f  %s\n", substr($u, 0, 62), $best['status'], $best['ms'], $best['q'], $best['dbms'], $d);
            if ($verbose && $user === null) {
                foreach ($best['queries'] as [$sql, $t]) {
                    printf("        %6.2f %s\n", $t, substr($sql, 0, 200));
                }
            }
        }
    }
}

if ($mode === 'dump') {
    $admin = User::query()->where('email', 'admin@example.test')->first();
    $r = run($argv[2], str_starts_with($argv[2], '/api/') ? $admin : null);
    foreach ($r['queries'] as [$sql, $t]) {
        printf("%6.2f %s\n", $t, $sql);
    }
}
