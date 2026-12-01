<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Core version
    |--------------------------------------------------------------------------
    |
    | Modules declare which core versions they support in module.json
    | ("requires": {"core": "^0.1"}). Bump this with every release.
    |
    */

    'version' => '0.1.0',

    /*
    |--------------------------------------------------------------------------
    | Modules
    |--------------------------------------------------------------------------
    |
    | Folder scanned for <Name>/module.json. Enabled state is stored in the
    | `modules` table; manage it with module:list, module:enable and
    | module:disable.
    |
    */

    'modules' => [
        'path' => app_path('Modules'),
    ],

];
