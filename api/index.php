<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Ensure Vercel detection and writable /tmp directories on read-only filesystem
putenv('VERCEL=1');
$_ENV['VERCEL'] = '1';
$_SERVER['VERCEL'] = '1';

$tmpDirs = [
    '/tmp/storage/app/public',
    '/tmp/storage/framework/cache/data',
    '/tmp/storage/framework/sessions',
    '/tmp/storage/framework/views',
    '/tmp/storage/logs',
    '/tmp/bootstrap/cache',
];

foreach ($tmpDirs as $dir) {
    if (! is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
}

$forceEnv = static function (string $key, string $value): void {
    putenv("{$key}={$value}");
    $_ENV[$key] = $value;
    $_SERVER[$key] = $value;
};

// Redirect all Laravel cache/compiled paths to /tmp
$forceEnv('APP_CONFIG_CACHE', '/tmp/bootstrap/cache/config.php');
$forceEnv('APP_EVENTS_CACHE', '/tmp/bootstrap/cache/events.php');
$forceEnv('APP_PACKAGES_CACHE', '/tmp/bootstrap/cache/packages.php');
$forceEnv('APP_ROUTES_CACHE', '/tmp/bootstrap/cache/routes-v7.php');
$forceEnv('APP_SERVICES_CACHE', '/tmp/bootstrap/cache/services.php');
$forceEnv('VIEW_COMPILED_PATH', '/tmp/storage/framework/views');
$forceEnv('LOG_CHANNEL', 'stderr');
$forceEnv('QUEUE_CONNECTION', 'sync');

if (! (getenv('APP_ENV') ?: ($_ENV['APP_ENV'] ?? ''))) {
    $forceEnv('APP_ENV', 'production');
}
if ((getenv('APP_DEBUG') ?: ($_ENV['APP_DEBUG'] ?? '')) === '') {
    $forceEnv('APP_DEBUG', 'false');
}

// Guard against trailing CR/whitespace in platform env vars (e.g. APP_KEY)
$rawAppKey = getenv('APP_KEY') ?: ($_ENV['APP_KEY'] ?? '');
if ($rawAppKey !== '' && trim($rawAppKey) !== $rawAppKey) {
    $forceEnv('APP_KEY', trim($rawAppKey));
}

// Match dynamic Vercel host/protocol so Vite & asset URLs resolve cleanly
if (! empty($_SERVER['HTTP_X_FORWARDED_HOST'])) {
    $proto = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? 'https';
    $host = $_SERVER['HTTP_X_FORWARDED_HOST'];
    $forceEnv('APP_URL', "{$proto}://{$host}");
}

// Fallback ephemeral SQLite in /tmp if no external DB is configured
$dbConnection = getenv('DB_CONNECTION') ?: ($_ENV['DB_CONNECTION'] ?? '');
$dbUrl = getenv('DB_URL') ?: ($_ENV['DB_URL'] ?? '');

$needsSqliteBootstrap = false;
if ($dbConnection === 'sqlite' || ($dbConnection === '' && $dbUrl === '')) {
    $sqlitePath = '/tmp/database.sqlite';
    $forceEnv('DB_CONNECTION', 'sqlite');
    $forceEnv('DB_DATABASE', $sqlitePath);
    $forceEnv('SESSION_DRIVER', 'cookie');
    $forceEnv('CACHE_STORE', 'array');

    if (! file_exists($sqlitePath) || filesize($sqlitePath) === 0) {
        @touch($sqlitePath);
        $needsSqliteBootstrap = true;
    }
}

require_once __DIR__.'/../vendor/autoload.php';

/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

if ($needsSqliteBootstrap) {
    $console = $app->make(Kernel::class);
    $console->call('migrate', ['--force' => true]);
    $console->call('db:seed', ['--force' => true]);
}

$app->handleRequest(Request::capture());
