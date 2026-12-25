<?php

declare(strict_types=1);

namespace App\Core\Forms;

use App\Core\Content\Actions\RenderEntryContent;
use App\Core\Content\Blocks\BlockRegistry;
use App\Core\Forms\Actions\FindPublicForm;
use App\Core\Forms\Blocks\FormBlock;
use App\Core\Forms\Models\Form;
use App\Core\Forms\Policies\FormPolicy;
use App\Core\Forms\Settings\FormsSettings;
use App\Core\Forms\Support\FormRegistry;
use App\Core\Modules\PermissionRegistry;
use App\Core\PageCache\Listeners\InvalidatePageCache;
use App\Core\Security\ClientAddress;
use App\Core\Settings\SettingsRegistry;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\HttpFoundation\Response;

/**
 * The form builder (task 3.4, ADR 0019): public forms built in the admin or declared by modules,
 * the `form` block, the public endpoint, and what visitors sent. Registered before the modules,
 * so they can add their forms.
 */
final class FormsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(FormRegistry::class);
        $this->app->scoped(FindPublicForm::class);
    }

    public function boot(): void
    {
        $this->app->make(PermissionRegistry::class)->register('Forms', FormPolicy::PERMISSIONS);
        $this->app->make(SettingsRegistry::class)->register(FormsSettings::class);
        $this->app->make(BlockRegistry::class)->register(new FormBlock);

        Gate::policy(Form::class, FormPolicy::class);

        $this->limits();

        // A changed form shows on every page that has it.
        $refresh = function (): void {
            $this->app->make(InvalidatePageCache::class)->site();
            $this->app->make(RenderEntryContent::class)->forgetAll();
        };
        Form::updated($refresh);
        Form::deleted($refresh);

        if (! $this->app->routesAreCached()) {
            $this->loadRoutesFrom(__DIR__.'/routes.php');
            $this->loadRoutesFrom(__DIR__.'/public.php');
        }
    }

    /**
     * docs/07: 5 sends a minute from one address; a daily ceiling stops a patient script. The last
     * two hold whatever addresses the requests come from, so that a script with many of them can
     * neither fill the inbox nor use up the host's email quota.
     */
    private function limits(): void
    {
        RateLimiter::for('forms', function (Request $request): array {
            $tooMany = function (Request $request, array $headers): Response {
                $message = __('Too many messages were sent. Please try again later.');

                return $request->expectsJson()
                    ? response()->json(['message' => $message], 429, $headers)
                    : response($message, 429, [...$headers, 'Content-Type' => 'text/plain; charset=UTF-8']);
            };

            $client = ClientAddress::rateKey($request->ip());

            return [
                Limit::perMinute(5)->by('minute:'.$client)->response($tooMany),
                Limit::perDay(100)->by('day:'.$client)->response($tooMany),
                Limit::perHour(max(1, (int) config('walnut.forms.max_per_hour', 200)))->by('form:'.(int) $request->route('form'))->response($tooMany),
                Limit::perDay(max(1, (int) config('walnut.forms.max_per_day', 2000)))->by('site')->response($tooMany),
            ];
        });
    }
}
