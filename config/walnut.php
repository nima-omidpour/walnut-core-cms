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
    | Main language (ADR 0020)
    |--------------------------------------------------------------------------
    |
    | The language whose pages have no URL prefix. A copy of app.locale's
    | value, which changes while a page in another language is shown. The
    | additional languages are switched on in the admin's settings.
    |
    */

    'main_locale' => env('APP_LOCALE', 'en'),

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
    | Extensions (ADR 0018)
    |--------------------------------------------------------------------------
    |
    | One site's own code: modules in <path>/modules (namespace Extensions\)
    | and themes in <path>/themes. Core releases ship the folder empty and
    | updates never touch what is inside. A core module or theme wins over an
    | extension with the same name.
    |
    */

    'extensions' => [
        'path' => env('WALNUT_EXTENSIONS_PATH', base_path('extensions')),
    ],

    /*
    |--------------------------------------------------------------------------
    | Forms (docs/07 "Public forms")
    |--------------------------------------------------------------------------
    |
    | min_seconds: a form sent sooner than this after its page was made is
    |              taken for a script.
    | captcha_seconds: how long a form's security question stays valid.
    | max_per_hour: messages one form takes in an hour, from all visitors.
    | max_per_day: messages all forms take in a day, from all visitors.
    | max_attachments_mb: files of all messages together; above it a form
    |              takes no more files. 0 means no limit.
    |
    */

    'forms' => [
        'min_seconds' => 3,
        'captcha_seconds' => 172800,
        'max_per_hour' => (int) env('FORMS_MAX_PER_HOUR', 200),
        'max_per_day' => (int) env('FORMS_MAX_PER_DAY', 2000),
        'max_attachments_mb' => (int) env('FORMS_MAX_ATTACHMENTS_MB', 1024),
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

        // Two-factor authentication (task 3.6). Code attempts use the login limits above.
        'two_factor' => [
            // How long a password-checked sign-in waits for its code.
            'challenge_minutes' => 10,
            // "Trust this device": a signed cookie, revoked when the password changes.
            'trusted_device_days' => 30,
            'recovery_codes' => 8,
            // Wrong app codes on one account within 24 hours before a long cooldown starts.
            'failures_per_day' => 20,
            'daily_cooldown_minutes' => 720,
            // Codes from one 30-second step before or after now are accepted (clock drift).
            'window' => 1,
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

    /*
    |--------------------------------------------------------------------------
    | Themes
    |--------------------------------------------------------------------------
    |
    | The public site renders with the active theme (a folder in `path`). If it
    | is missing or broken, `fallback` is used, then the core views alone.
    | Views resolve child theme, theme, core (ADR 0005). Assets are copied to
    | `public_path` by `php artisan theme:publish`. A theme chosen on the
    | admin's theme screen wins over `active` (ADR 0016).
    |
    */

    'themes' => [
        'path' => env('WALNUT_THEMES_PATH', base_path('themes')),
        'active' => env('WALNUT_THEME', 'default'),
        'fallback' => 'default',
        'core_views' => resource_path('views/theme'),
        'public_path' => public_path('themes'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Video providers
    |--------------------------------------------------------------------------
    |
    | The providers the video block may embed (docs/07): the block stores the
    | provider and the video id, never embed code. Known providers: aparat,
    | youtube, vimeo. Only Aparat by default, since foreign services may be
    | unreachable for visitors in Iran. Comma-separated in the env variable.
    |
    */

    'video_providers' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('WALNUT_VIDEO_PROVIDERS', 'aparat')),
    ))),

    /*
    |--------------------------------------------------------------------------
    | Rendered content cache
    |--------------------------------------------------------------------------
    |
    | Seconds an entry's rendered block HTML is kept. Saving the entry clears
    | it at once; this only bounds how long a change elsewhere (such as media)
    | can take to show.
    |
    */

    'render_cache_ttl' => (int) env('WALNUT_RENDER_CACHE_TTL', 86400),

    'trusted_proxies' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('TRUSTED_PROXIES', '')),
    ))),

    /*
    |--------------------------------------------------------------------------
    | Media library (docs/07 "Uploads and media", ADR 0008)
    |--------------------------------------------------------------------------
    |
    | `allowed_extensions` maps each extension to the MIME types that `finfo` may detect in
    | the file's content for it; both checks must agree. Extensions in MediaFileGuard's
    | always-blocked list (scripts, HTML, SVG) are refused even when listed here.
    | `max_upload_mb` limits a whole file, chunked or not. `chunk_size_kb` is lowered to the
    | host's upload_max_filesize and post_max_size when those are smaller.
    | `max_storage_mb` limits the whole library and `max_daily_mb` one person's uploads in 24
    | hours; `min_free_mb` is what must stay free on the server's disk. 0 turns one off.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Guest page cache (task 1.19, docs/07 "Guest page cache")
    |--------------------------------------------------------------------------
    |
    | Whole public pages for visitors who are not signed in. `store` is a cache store from
    | config/cache.php: the `pages` file store on shared hosting, `redis` on a VPS (with a
    | noeviction or volatile-* policy, so invalidation times are never evicted). `query` lists
    | the query parameters that make a different page; all others are ignored. Off by default
    | in local development, so view changes show at once.
    |
    */

    'page_cache' => [
        'enabled' => (bool) env('PAGE_CACHE_ENABLED', env('APP_ENV', 'production') !== 'local'),
        'store' => env('PAGE_CACHE_STORE', 'pages'),
        'ttl' => (int) env('PAGE_CACHE_TTL', 86400),
        'query' => ['page'],
        // More stored pages than this in the file store and the hourly page-cache:prune deletes the
        // oldest.
        'max_pages' => (int) env('PAGE_CACHE_MAX_PAGES', 20000),
    ],

    /*
    | Backups (task 2.7, ADR 0011). A daily encrypted zip of the database and the media folder on
    | the private `backups` disk (storage/app/private/backups). Nothing is written without a
    | password of at least `min_password_length` characters in BACKUP_ARCHIVE_PASSWORD. For an
    | off-site copy, name a disk from config/filesystems.php in BACKUP_OFFSITE_DISK (for example an
    | S3-compatible disk of a domestic provider). APP_KEY and .env are never in a backup.
    */
    'backups' => [
        'disk' => 'backups',
        'password' => env('BACKUP_ARCHIVE_PASSWORD'),
        'min_password_length' => 16,
        'offsite_disk' => env('BACKUP_OFFSITE_DISK'),
        'keep' => (int) env('BACKUP_KEEP', 14),
        // UTC; 00:30 is 04:00 in Tehran, when traffic is lowest.
        'schedule_at' => env('BACKUP_AT', '00:30'),
        // Rows per INSERT when dumping, and files added to the zip before it is closed and reopened.
        'database_chunk' => 1000,
        'zip_batch' => 200,
        // Tables kept for their structure only: they hold transient data.
        'skip_rows' => ['cache', 'cache_locks', 'sessions', 'jobs', 'job_batches', 'failed_jobs'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Content
    |--------------------------------------------------------------------------
    |
    | revisions_keep: how many of the newest snapshots (task 3.1) are kept per
    | entry; older ones are deleted when a new one is taken. At least 1.
    |
    */

    'content' => [
        'revisions_keep' => (int) env('WALNUT_REVISIONS_KEEP', 20),
    ],

    'media' => [
        'disk' => env('MEDIA_DISK', 'media'),
        'max_upload_mb' => (int) env('MEDIA_MAX_UPLOAD_MB', 64),
        'max_storage_mb' => (int) env('MEDIA_MAX_STORAGE_MB', 20480),
        'max_daily_mb' => (int) env('MEDIA_MAX_DAILY_MB', 2048),
        'min_free_mb' => (int) env('MEDIA_MIN_FREE_MB', 200),
        'max_pixels' => 40_000_000,
        'chunk_size_kb' => (int) env('MEDIA_CHUNK_SIZE_KB', 2048),
        'max_open_uploads' => 5,
        'upload_ttl_hours' => 24,
        'allowed_extensions' => [
            'jpg' => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'png' => ['image/png'],
            'gif' => ['image/gif'],
            'webp' => ['image/webp'],
            'avif' => ['image/avif'],
            'pdf' => ['application/pdf'],
            'mp4' => ['video/mp4'],
            'webm' => ['video/webm', 'audio/webm'],
            'mp3' => ['audio/mpeg', 'audio/mp3'],
            'doc' => ['application/msword', 'application/vnd.ms-office', 'application/CDFV2'],
            'xls' => ['application/vnd.ms-excel', 'application/vnd.ms-office', 'application/CDFV2'],
            'ppt' => ['application/vnd.ms-powerpoint', 'application/vnd.ms-office', 'application/CDFV2'],
            // Older libmagic reports Office Open XML files as plain zip archives.
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
            'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'],
            'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip'],
        ],
    ],

];
