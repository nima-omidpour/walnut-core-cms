<?php

use App\Core\Activity\ActivityServiceProvider;
use App\Core\Api\ApiServiceProvider;
use App\Core\Auth\AuthServiceProvider;
use App\Core\Backups\BackupsServiceProvider;
use App\Core\Content\ContentServiceProvider;
use App\Core\Dashboard\DashboardServiceProvider;
use App\Core\Forms\FormsServiceProvider;
use App\Core\Hooks\HookServiceProvider;
use App\Core\I18n\I18nServiceProvider;
use App\Core\Installer\InstallerServiceProvider;
use App\Core\Media\MediaServiceProvider;
use App\Core\Modules\ModuleServiceProvider;
use App\Core\Navigation\NavigationServiceProvider;
use App\Core\PageCache\PageCacheServiceProvider;
use App\Core\Redirects\RedirectsServiceProvider;
use App\Core\Security\SecurityServiceProvider;
use App\Core\Seo\SeoServiceProvider;
use App\Core\Settings\SettingsServiceProvider;
use App\Core\System\SystemServiceProvider;
use App\Core\Themes\ThemeServiceProvider;
use App\Core\Translation\TranslationServiceProvider;
use App\Core\Users\UsersServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\TypeScriptTransformerServiceProvider;

return [
    // First: until the site is installed it supplies the settings a fresh upload lacks.
    InstallerServiceProvider::class,
    AppServiceProvider::class,
    HookServiceProvider::class,
    SettingsServiceProvider::class,
    // Before the modules, so they can register public routes in every language.
    I18nServiceProvider::class,
    // Before the modules, so they can declare their forms.
    FormsServiceProvider::class,
    ModuleServiceProvider::class,
    ActivityServiceProvider::class,
    ApiServiceProvider::class,
    AuthServiceProvider::class,
    UsersServiceProvider::class,
    ContentServiceProvider::class,
    TranslationServiceProvider::class,
    MediaServiceProvider::class,
    NavigationServiceProvider::class,
    PageCacheServiceProvider::class,
    DashboardServiceProvider::class,
    SeoServiceProvider::class,
    RedirectsServiceProvider::class,
    SecurityServiceProvider::class,
    BackupsServiceProvider::class,
    ThemeServiceProvider::class,
    SystemServiceProvider::class,
    TypeScriptTransformerServiceProvider::class,
];
