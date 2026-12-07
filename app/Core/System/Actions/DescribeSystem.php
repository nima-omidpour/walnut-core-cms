<?php

declare(strict_types=1);

namespace App\Core\System\Actions;

use App\Core\Dashboard\Data\HealthCardData;
use App\Core\Dashboard\Widgets\HealthWidget;
use App\Core\System\Data\SystemCheckData;
use App\Core\System\Data\SystemOverviewData;
use App\Models\User;

/**
 * What the system screen shows (task 3.10): whether the server can run the CMS (PHP version,
 * extensions, free disk space, writable folders), then the scheduler, queue, backup and docs/07
 * security checks, which are the dashboard's own so the two never disagree.
 */
final class DescribeSystem
{
    private const MIN_PHP = '8.3.0';

    /** Each entry is satisfied by any one of its names. */
    private const EXTENSIONS = [
        ['ctype'], ['curl'], ['fileinfo'], ['intl'], ['mbstring'], ['openssl'],
        ['pdo_mysql', 'pdo_sqlite'], ['tokenizer'], ['xml'], ['zip'], ['gd', 'imagick'],
    ];

    private const LOW_DISK_BYTES = 500 * 1024 * 1024;

    public function __construct(private readonly HealthWidget $health) {}

    public function handle(User $user): SystemOverviewData
    {
        /** @var HealthCardData $card */
        $card = $this->health->data($user);

        return new SystemOverviewData(
            server: [$this->php(), $this->extensions(), $this->disk(), $this->writable()],
            site: $card->checks,
            cms_version: (string) config('walnut.version'),
        );
    }

    private function php(): SystemCheckData
    {
        return new SystemCheckData('php', version_compare(PHP_VERSION, self::MIN_PHP, '>=') ? 'ok' : 'warning', PHP_VERSION);
    }

    private function extensions(): SystemCheckData
    {
        $missing = [];
        foreach (self::EXTENSIONS as $alternatives) {
            if (array_filter($alternatives, 'extension_loaded') === []) {
                $missing[] = implode(' / ', $alternatives);
            }
        }

        return $missing === []
            ? new SystemCheckData('extensions', 'ok')
            : new SystemCheckData('extensions', 'warning', implode(', ', $missing));
    }

    /** Shared hosts often disable disk_free_space(); the line is then fine and has no value. */
    private function disk(): SystemCheckData
    {
        $free = function_exists('disk_free_space') ? @disk_free_space(storage_path()) : false;

        return $free === false
            ? new SystemCheckData('disk', 'ok')
            : new SystemCheckData('disk', $free < self::LOW_DISK_BYTES ? 'warning' : 'ok', sprintf('%.0f', $free));
    }

    private function writable(): SystemCheckData
    {
        $folders = [
            'storage' => storage_path(),
            'storage/logs' => storage_path('logs'),
            'bootstrap/cache' => base_path('bootstrap/cache'),
        ];
        $locked = array_keys(array_filter($folders, fn (string $path): bool => ! is_writable($path)));

        return $locked === []
            ? new SystemCheckData('writable', 'ok')
            : new SystemCheckData('writable', 'warning', implode(', ', $locked));
    }
}
