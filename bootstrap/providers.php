<?php

use App\Core\Auth\AuthServiceProvider;
use App\Core\Hooks\HookServiceProvider;
use App\Core\Modules\ModuleServiceProvider;
use App\Core\Settings\SettingsServiceProvider;
use App\Core\Users\UsersServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    HookServiceProvider::class,
    SettingsServiceProvider::class,
    ModuleServiceProvider::class,
    AuthServiceProvider::class,
    UsersServiceProvider::class,
];
