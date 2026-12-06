<?php

declare(strict_types=1);

namespace App\Core\Security\Actions;

use App\Core\Media\Actions\ProtectMediaFolder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Proves that the public media folder never runs PHP (docs/07 "Public media folder", task 2.5).
 * Puts a harmless `.php` file with a random name in the folder, requests it from the site's
 * own address, and deletes it again. The file only prints a marker that is split in its
 * source, so the marker appears in the response only if PHP ran it. A 403 (the folder's
 * .htaccess at work) or the plain source (a server that does not run PHP there) both pass.
 *
 * The result goes to the cache for the dashboard's site health card: `ok`, `warning` (PHP ran:
 * the server ignores .htaccess, as Nginx and `php artisan serve` do) or `unknown` (the site could
 * not reach itself, which some hosts block; the check is then left off the card).
 */
final class ProbeMediaFolder
{
    public const CACHE_KEY = 'walnut:security:media-probe';

    public const MARKER = 'walnut-probe-executed';

    private const TIMEOUT_SECONDS = 5;

    public function __construct(private readonly ProtectMediaFolder $protect) {}

    /**
     * @return 'ok'|'warning'|'unknown'
     */
    public function handle(): string
    {
        $name = (string) config('walnut.media.disk', 'media');

        // Object storage never runs code.
        if (config("filesystems.disks.{$name}.driver") !== 'local') {
            return $this->remember('ok');
        }

        // The rules every upload relies on; the probe then shows whether the server obeys them.
        $this->protect->handle();

        $disk = Storage::disk($name);
        $file = 'walnut-probe-'.bin2hex(random_bytes(12)).'.php';
        $source = "<?php\n// Walnut CMS media folder probe (site health). Safe to delete.\necho 'walnut-probe-'.'executed';\n";

        if (! $disk->put($file, $source)) {
            return $this->remember('unknown');
        }

        try {
            $response = Http::timeout(self::TIMEOUT_SECONDS)
                ->connectTimeout(self::TIMEOUT_SECONDS)
                // The site's own address, perhaps with a certificate the server itself does not
                // trust; the body is only searched for the marker.
                ->withoutVerifying()
                ->withOptions(['allow_redirects' => ['max' => 3, 'protocols' => ['http', 'https']]])
                ->get($disk->url($file));

            $status = str_contains($response->body(), self::MARKER) ? 'warning' : 'ok';
        } catch (Throwable) {
            $status = 'unknown';
        } finally {
            $disk->delete($file);
        }

        return $this->remember($status);
    }

    /**
     * @param  'ok'|'warning'|'unknown'  $status
     * @return 'ok'|'warning'|'unknown'
     */
    private function remember(string $status): string
    {
        Cache::forever(self::CACHE_KEY, ['status' => $status, 'at' => now()->getTimestamp()]);

        return $status;
    }
}
