<?php

use App\Core\Hooks\HookServiceProvider;
use App\Core\Modules\ModuleServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    HookServiceProvider::class,
    ModuleServiceProvider::class,
];
