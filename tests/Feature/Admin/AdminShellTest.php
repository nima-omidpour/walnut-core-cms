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
