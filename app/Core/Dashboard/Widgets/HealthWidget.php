<?php

declare(strict_types=1);

namespace App\Core\Dashboard\Widgets;

use App\Core\Dashboard\DashboardWidget;
use App\Core\Dashboard\DashboardWidgets;
use App\Core\Dashboard\Data\HealthCardData;
use App\Core\Dashboard\Data\HealthCheckData;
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
 * silently loses), whether the sitemap exists, and two settings that should not be left on
 * (debug outside local development, maintenance mode). For those who may view settings.
 */
final class HealthWidget implements DashboardWidget
{
    /** The scheduler writes this every minute (routes/console.php). */
    public const HEARTBEAT = 'walnut:scheduler:heartbeat';

    private const SCHEDULER_STALE_SECONDS = 300;

    private const QUEUE_BACKLOG = 100;

    public function __construct(private readonly SettingsManager $settings) {}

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
            $this->debug(),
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

    private function debug(): HealthCheckData
    {
        return new HealthCheckData('debug', config('app.debug') === true && app()->isProduction() ? 'warning' : 'ok');
    }

    private function maintenance(): HealthCheckData
    {
        return new HealthCheckData(
            'maintenance',
            $this->settings->get(MaintenanceSettings::name(), 'mode') === true ? 'warning' : 'ok',
        );
    }
}
