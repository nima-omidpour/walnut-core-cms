<?php

declare(strict_types=1);

namespace App\Core\Installer\Actions;

use App\Core\Installer\Exceptions\InstallerException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Installer self-test (docs/07): requests /.env, /storage/logs/laravel.log and /composer.json over
 * HTTP and fails if any of them is served. That happens when the domain's document root is the
 * app folder instead of `public/`. A file only counts as served when the response contains
 * something only that file holds (the new APP_KEY, a marker just written to the log, the
 * framework's package name), so a "not found" page answered with status 200 is not mistaken
 * for it.
 *
 * Only this site's own address is requested: the scheme and host of the current request, and
 * the folder above `public` when the app is reached through it.
 */
final class CheckPrivateFilesHidden
{
    private const TIMEOUT_SECONDS = 5;

    /**
     * @throws InstallerException
     */
    public function handle(Request $request, string $appKey): void
    {
        // PHP's built-in server (php artisan serve, development only) always serves public/, and
        // it handles one request at a time, so it could not answer a request made from inside
        // one of its own requests.
        if (PHP_SAPI === 'cli-server') {
            return;
        }

        $needles = [
            '.env' => $appKey,
            'storage/logs/laravel.log' => $this->logMarker(),
            'composer.json' => '"laravel/framework"',
        ];

        $reached = false;
        $exposed = [];

        foreach ($this->bases($request) as $base) {
            foreach ($needles as $file => $needle) {
                try {
                    $response = Http::timeout(self::TIMEOUT_SECONDS)
                        ->connectTimeout(self::TIMEOUT_SECONDS)
                        // Our own host, possibly with a certificate not trusted yet; the body is
                        // only searched for a marker, never used.
                        ->withoutVerifying()
                        ->withOptions(['allow_redirects' => ['max' => 3, 'protocols' => ['http', 'https']]])
                        ->get($base.'/'.$file);
                } catch (Throwable) {
                    continue;
                }

                $reached = true;

                if ($response->successful() && str_contains($response->body(), $needle)) {
                    $exposed[] = '/'.$file;
                }
            }
        }

        if (! $reached) {
            throw InstallerException::selfTestUnreachable();
        }

        if ($exposed !== []) {
            throw InstallerException::filesExposed(array_values(array_unique($exposed)));
        }
    }

    /**
     * @return list<string>
     */
    private function bases(Request $request): array
    {
        $host = $request->getSchemeAndHttpHost();
        $root = rtrim($request->root(), '/');

        return array_values(array_unique([
            $host,
            $root,
            (string) preg_replace('#/public$#', '', $root),
        ]));
    }

    /** Writes a random line to the log so that a served log file can be recognised. */
    private function logMarker(): string
    {
        $marker = 'walnut-install-check-'.bin2hex(random_bytes(8));
        $log = storage_path('logs/laravel.log');

        if (! is_dir(dirname($log))) {
            @mkdir(dirname($log), 0755, true);
        }

        @file_put_contents(
            $log,
            '['.now()->format('Y-m-d H:i:s').'] installer.INFO: Self-test marker '.$marker.PHP_EOL,
            FILE_APPEND | LOCK_EX,
        );

        return $marker;
    }
}
