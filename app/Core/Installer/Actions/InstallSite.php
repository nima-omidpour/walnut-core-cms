<?php

declare(strict_types=1);

namespace App\Core\Installer\Actions;

use App\Core\Installer\Data\DatabaseCredentials;
use App\Core\Installer\Exceptions\InstallerException;
use App\Core\Installer\Installation;
use App\Core\Media\Actions\ProtectMediaFolder;
use App\Core\Settings\Groups\GeneralSettings;
use App\Core\Settings\SettingsManager;
use App\Core\Themes\Actions\PublishThemeAssets;
use App\Core\Themes\ThemeManager;
use App\Core\Users\Support\DefaultRoles;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Console\Kernel as Artisan;
use Illuminate\Database\DatabaseManager;
use Illuminate\Http\Request;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Throwable;

/**
 * The installer's last step (docs/07 "Installer"):
 *
 * 1. checks the requirements and the database again;
 * 2. writes .env (APP_ENV=production, APP_DEBUG=false, the new APP_KEY, mode 0640);
 * 3. refuses to go on if .env, the log or composer.json can be downloaded, and then puts the
 *    previous .env back;
 * 4. runs the migrations and seeders (roles and permissions, built-in taxonomies);
 * 5. saves the site name and creates the first Super Admin (ADR 0003: the only way one is made);
 * 6. protects the media folder and publishes the theme's files;
 * 7. locks the installer.
 *
 * Every step after 3 can run again: if one fails, the installer stays unlocked and the owner
 * runs it again after fixing the cause.
 */
final class InstallSite
{
    public function __construct(
        private readonly Installation $installation,
        private readonly CheckRequirements $requirements,
        private readonly TestDatabaseConnection $testDatabase,
        private readonly WriteEnvironmentFile $environment,
        private readonly CheckPrivateFilesHidden $privateFiles,
        private readonly DatabaseManager $database,
        private readonly Artisan $artisan,
        private readonly SettingsManager $settings,
        private readonly ProtectMediaFolder $protectMedia,
        private readonly ThemeManager $themes,
        private readonly PublishThemeAssets $publishTheme,
        private readonly LoggerInterface $log,
    ) {}

    /**
     * @param  array{site_name: string, site_url: string, admin_name: string, admin_email: string, admin_password: string}  $site  validated input
     *
     * @throws InstallerException
     */
    public function handle(DatabaseCredentials $credentials, array $site, Request $request): User
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(300);
        }
        // A closed browser tab must not stop the installer halfway.
        ignore_user_abort(true);

        if (! CheckRequirements::allPassed($this->requirements->handle())) {
            throw InstallerException::requirementsNotMet();
        }

        $this->testDatabase->handle($credentials);

        $appKey = $this->installation->key();
        $previous = $this->environment->handle($this->environmentValues($credentials, $site, $appKey));

        try {
            $this->privateFiles->handle($request, $appKey);
        } catch (InstallerException $e) {
            $this->environment->restore($previous);

            throw $e;
        }

        $this->useDatabase($credentials);

        $this->step(__('running the database migrations'), fn () => $this->artisan('migrate'));
        $this->step(__('creating the roles and built-in content types'), fn () => $this->artisan('db:seed'));
        $this->step(__('saving the site name'), fn () => $this->settings->update(GeneralSettings::name(), [
            'site_name' => $site['site_name'],
        ]));
        $admin = $this->step(__('creating the admin account'), fn (): User => $this->createAdmin($site));
        $this->step(__('protecting the media folder'), fn () => $this->protectMedia->handle());
        $this->step(__('publishing the theme files'), function (): void {
            foreach ($this->themes->chain() as $theme) {
                $this->publishTheme->handle($theme);
            }
        });
        // A config cache would ignore the new .env.
        $this->step(__('clearing the configuration cache'), fn () => $this->artisan('config:clear'));
        $this->step(__('locking the installer'), fn () => $this->installation->lock());

        $this->log->info('Walnut was installed.', ['admin_id' => $admin->id]);

        return $admin;
    }

    /**
     * @param  array{site_name: string, site_url: string, admin_name: string, admin_email: string, admin_password: string}  $site
     * @return array<string, string>
     */
    private function environmentValues(DatabaseCredentials $credentials, array $site, string $appKey): array
    {
        $host = (string) parse_url($site['site_url'], PHP_URL_HOST);

        return [
            'APP_NAME' => $site['site_name'],
            'APP_ENV' => 'production',
            'APP_KEY' => $appKey,
            'APP_DEBUG' => 'false',
            'APP_URL' => $site['site_url'],
            'APP_LOCALE' => 'fa',
            'LOG_LEVEL' => 'warning',
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => $credentials->host,
            'DB_PORT' => (string) $credentials->port,
            'DB_DATABASE' => $credentials->database,
            'DB_USERNAME' => $credentials->username,
            'DB_PASSWORD' => $credentials->password,
            'IMAGE_DRIVER' => extension_loaded('gd') ? 'gd' : 'imagick',
            'MAIL_FROM_ADDRESS' => 'no-reply@'.preg_replace('/^www\./', '', $host),
        ];
    }

    /** This request goes on with the new database; the next one reads it from .env. */
    private function useDatabase(DatabaseCredentials $credentials): void
    {
        config([
            'database.default' => 'mysql',
            'database.connections.mysql' => $credentials->connectionConfig(),
        ]);

        $this->database->purge('mysql');
        $this->database->setDefaultConnection('mysql');
    }

    /**
     * @param  array{site_name: string, site_url: string, admin_name: string, admin_email: string, admin_password: string}  $site
     */
    private function createAdmin(array $site): User
    {
        return $this->database->connection()->transaction(function () use ($site): User {
            // Running the installer again after a later step failed updates the same account.
            $user = User::query()->where('email', $site['admin_email'])->first() ?? new User;

            $user->forceFill([
                'name' => $site['admin_name'],
                'email' => $site['admin_email'],
                'locale' => 'fa',
                'is_active' => true,
                'password' => $site['admin_password'],
                'password_changed_at' => now(),
                'email_verified_at' => now(),
            ])->save();

            $user->syncRoles([DefaultRoles::SUPER_ADMIN]);

            return $user;
        });
    }

    private function artisan(string $command): void
    {
        $arguments = $command === 'config:clear' ? [] : ['--force' => true];

        if ($this->artisan->call($command, $arguments) !== 0) {
            throw new RuntimeException($command.' failed: '.trim($this->artisan->output()));
        }
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     *
     * @throws InstallerException
     */
    private function step(string $name, Closure $callback): mixed
    {
        try {
            return $callback();
        } catch (Throwable $e) {
            $this->log->error('Installer step failed: '.$name, ['exception' => $e]);

            throw InstallerException::stepFailed($name, $e);
        }
    }
}
