<?php

use Illuminate\Http\Request;

// Router for PHP's built-in server in `scripts/perf/run.sh ttfb`: serves the project's public/
// folder with storage in a separate folder (installed, with its own cache and views), so the
// development storage and installer state are not touched.

$root = (string) getenv('WALNUT_ROOT');
$path = (string) parse_url((string) $_SERVER['REQUEST_URI'], PHP_URL_PATH);

if ($path !== '/' && is_file($root.'/public'.$path)) {
    return false;
}

define('LARAVEL_START', microtime(true));

require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->useStoragePath((string) getenv('WALNUT_PERF_STORAGE'));
$app->handleRequest(Request::capture());
