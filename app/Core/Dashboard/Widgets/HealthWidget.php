<?php

declare(strict_types=1);

namespace App\Core\Dashboard\Widgets;

use App\Core\Backups\Support\BackupStatus;
use App\Core\Dashboard\DashboardWidget;
use App\Core\Dashboard\DashboardWidgets;
use App\Core\Dashboard\Data\HealthCardData;
use App\Core\Dashboard\Data\HealthCheckData;
use App\Core\Installer\Installation;
use App\Core\Security\Actions\ProbeMediaFolder;
use App\Core\Seo\Actions\BuildSitemaps;
use App\Core\Settings\Groups\MaintenanceSettings;
use App\Core\Settings\SettingsManager;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\LaravelData\Data;

/**
 * "Site health": whether the scheduler and queue are running (the two things shared hosting
 * silently loses), whether the sitemap exists, maintenance mode, and the production checks of
 * docs/07 (task 2.5): debug mode off, APP_ENV=production, the installer locked, HTTPS, and an
 * uploaded .php file unable to run in the media folder (ProbeMediaFolder, hourly). On a
 * development machine the production checks warn too, on purpose. For those who may view settings.
 */
final class HealthWidget implements DashboardWidget
{
    /** The scheduler writes this every minute (routes/console.php). */
    public const HEARTBEAT = 'walnut:scheduler:heartbeat';

    private const SCHEDULER_STALE_SECONDS = 300;

    private const QUEUE_BACKLOG = 100;

    public function __construct(
        private readonly SettingsManager $settings,
        private readonly Installation $installation,
    ) {}

    public function key(): string
    {
        return 'health';
    }

    public function permission(): string
    {
        return 'settings.view';
    }

    public function column(): string
    {
        return DashboardWidgets::SIDE;
    }

    public function position(): int
    {
        return 20;
    }

    public function data(User $user): Data
    {
        return new HealthCardData([
            $this->scheduler(),
            $this->queue(),
            $this->sitemap(),
            $this->backup(),
            $this->debug(),
            $this->environment(),
            $this->installer(),
            $this->https(),
            ...$this->mediaProbe(),
            $this->maintenance(),
        ]);
    }

    public function waiting(User $user): int
    {
        return 0;
    }

    private function scheduler(): HealthCheckData
    {
        $beat = Cache::get(self::HEARTBEAT);
        $at = is_int($beat) ? CarbonImmutable::createFromTimestampUTC($beat) : null;
        $fresh = $at !== null && $at->diffInSeconds(now(), true) <= self::SCHEDULER_STALE_SECONDS;

        return new HealthCheckData('scheduler', $fresh ? 'ok' : 'warning', at: $at?->toIso8601String());
    }

    private function queue(): HealthCheckData
    {
        if (config('queue.default') !== 'database' || ! Schema::hasTable('jobs')) {
            return new HealthCheckData('queue', 'ok');
        }

        $pending = DB::table('jobs')->count();
        $failed = Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0;

        return $failed > 0
            ? new HealthCheckData('queue_failed', 'warning', count: $failed)
            : new HealthCheckData('queue', $pending > self::QUEUE_BACKLOG ? 'warning' : 'ok', count: $pending);
    }

    private function sitemap(): HealthCheckData
    {
        $file = public_path(BuildSitemaps::INDEX);
        $time = is_file($file) ? filemtime($file) : false;

        return $time === false
            ? new HealthCheckData('sitemap', 'warning')
            : new HealthCheckData('sitemap', 'ok', at: CarbonImmutable::createFromTimestampUTC($time)->toIso8601String());
    }

    /** A backup less than two days old, with the archive password set (task 2.7). */
    private function backup(): HealthCheckData
    {
        $last = BackupStatus::last();

        return new HealthCheckData(
            'backup',
            BackupStatus::isHealthy() ? 'ok' : 'warning',
            at: $last !== null && $last['status'] === 'ok'
                ? CarbonImmutable::createFromTimestampUTC($last['at'])->toIso8601String()
                : null,
        );
    }

    private function debug(): HealthCheckData
    {
        return new HealthCheckData('debug', config('app.debug') === true ? 'warning' : 'ok');
    }

    private function environment(): HealthCheckData
    {
        return new HealthCheckData('environment', app()->isProduction() ? 'ok' : 'warning');
    }

    /** Locked, and the setup token and pre-install key files are gone (Installation::lock()). */
    private function installer(): HealthCheckData
    {
        $leftovers = is_file(storage_path(Installation::TOKEN_FILE)) || is_file(storage_path(Installation::KEY_FILE));

        return new HealthCheckData('installer', $this->installation->isInstalled() && ! $leftovers ? 'ok' : 'warning');
    }

    /** APP_URL is https://, so links, cookies (Secure) and redirects use HTTPS. */
    private function https(): HealthCheckData
    {
        $secure = str_starts_with(strtolower((string) config('app.url')), 'https://');

        return new HealthCheckData('https', $secure ? 'ok' : 'warning');
    }

    /**
     * The hourly media folder probe; no line until it has run, or when the site cannot reach
     * its own address.
     *
     * @return list<HealthCheckData>
     */
    private function mediaProbe(): array
    {
        $result = Cache::get(ProbeMediaFolder::CACHE_KEY);

        if (! is_array($result) || ! in_array($result['status'] ?? null, ['ok', 'warning'], true) || ! is_int($result['at'] ?? null)) {
            return [];
        }

        return [new HealthCheckData(
            'media_probe',
            $result['status'],
            at: $result['status'] === 'ok' ? CarbonImmutable::createFromTimestampUTC($result['at'])->toIso8601String() : null,
        )];
    }

    private function maintenance(): HealthCheckData
    {
        return new HealthCheckData(
            'maintenance',
            $this->settings->get(MaintenanceSettings::name(), 'mode') === true ? 'warning' : 'ok',
        );
    }
}
