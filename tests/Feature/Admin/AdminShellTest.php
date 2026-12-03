<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Vite;

beforeEach(function (): void {
    // Backend CI has no `npm run build`, so serve the shell from a throwaway Vite manifest.
    $directory = public_path('build-test');
    File::ensureDirectoryExists($directory);
    File::put($directory.'/manifest.json', json_encode([
        'resources/admin/main.tsx' => [
            'file' => 'assets/admin-test.js',
            'src' => 'resources/admin/main.tsx',
            'isEntry' => true,
        ],
    ], JSON_THROW_ON_ERROR));

    Vite::useBuildDirectory('build-test');
    // Ignore public/hot from a running `npm run dev`: these tests use the built assets.
    Vite::useHotFile($directory.'/hot');
});

afterEach(function (): void {
    File::deleteDirectory(public_path('build-test'));
});

it('serves the Blade shell with the Vite entry', function (string $path): void {
    $response = $this->get($path)->assertOk();

    $response->assertSee('id="admin-root"', false)
        ->assertSee('build-test/assets/admin-test.js', false)
        ->assertSee('lang="fa" dir="rtl"', false)
        ->assertSee('noindex', false);
})->with(['/admin', '/admin/', '/admin/users', '/admin/users/12/edit', '/admin/login']);

it('loads the React refresh preamble before the entry when the Vite dev server runs', function (): void {
    // `npm run dev` writes public/hot; without the preamble the admin stays blank in development.
    $hot = public_path('build-test/hot');
    File::put($hot, 'http://127.0.0.1:5173');
    Vite::useHotFile($hot);

    $html = $this->get('/admin')->assertOk()->getContent();

    expect($html)->toContain('window.$RefreshReg$')
        ->and(strpos((string) $html, '@react-refresh'))->toBeLessThan(strpos((string) $html, 'resources/admin/main.tsx'));
});

it('serves the shell to guests too, so the SPA can show its login screen', function (): void {
    $this->get('/admin/users')->assertOk()->assertSee('admin-root', false);
});

it('does not turn the POST routes under /admin into the shell', function (): void {
    $this->postJson('/admin/login', [])->assertUnprocessable();
});

it('does not serve the shell for the API or other paths', function (): void {
    $this->getJson('/api/admin/v1/me')->assertUnauthorized();
    $this->get('/administrator')->assertNotFound();
});
