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

    /*
    |--------------------------------------------------------------------------
    | Authentication (docs/07 "Authentication and sessions")
    |--------------------------------------------------------------------------
    |
    | idle_timeout:     minutes without a request before the session ends.
    | absolute_timeout: minutes after login when the session ends regardless.
    | login:            per-minute limits per IP and per account, then a
    |                   cooldown after repeated failures. Accounts are never
    |                   locked permanently.
    |
    */

    'auth' => [
        'idle_timeout' => (int) env('SESSION_LIFETIME', 60),
        'absolute_timeout' => (int) env('AUTH_ABSOLUTE_TIMEOUT', 720),

        'login' => [
            'max_attempts_per_minute' => 5,
            'cooldown_after_failures' => 10,
            'failure_window_minutes' => 15,
            'cooldown_minutes' => 15,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Trusted proxies
    |--------------------------------------------------------------------------
    |
    | Comma-separated IPs or CIDR ranges of a CDN or reverse proxy actually in
    | front of the site (e.g. ArvanCloud). Leave empty when there is none.
    | Never use "*" unless the proxy strips client-supplied X-Forwarded-*
    | headers, or rate limits and logs will see forged client IPs.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Display timezone
    |--------------------------------------------------------------------------
    |
    | Timestamps are stored in UTC (app.timezone stays UTC). This is the zone in
    | which Jalali dates are shown and typed dates are read.
    |
    */

    'display_timezone' => env('WALNUT_DISPLAY_TIMEZONE', 'Asia/Tehran'),

    'trusted_proxies' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('TRUSTED_PROXIES', '')),
    ))),

];
