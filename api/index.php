<?php

use Illuminate\Contracts\Console\Kernel;

// Prepare writable /tmp directories for Vercel's read-only serverless filesystem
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

// Fallback ephemeral SQLite in /tmp if no external DB is configured on Vercel
$dbConnection = getenv('DB_CONNECTION') ?: ($_ENV['DB_CONNECTION'] ?? '');
$dbUrl = getenv('DB_URL') ?: ($_ENV['DB_URL'] ?? '');

$needsSqliteBootstrap = false;
if ($dbConnection === 'sqlite' || ($dbConnection === '' && $dbUrl === '')) {
    $sqlitePath = '/tmp/database.sqlite';
    putenv('DB_CONNECTION=sqlite');
    $_ENV['DB_CONNECTION'] = 'sqlite';
    putenv("DB_DATABASE={$sqlitePath}");
    $_ENV['DB_DATABASE'] = $sqlitePath;

    if (! file_exists($sqlitePath) || filesize($sqlitePath) === 0) {
        @touch($sqlitePath);
        $needsSqliteBootstrap = true;
    }
}

if ($needsSqliteBootstrap) {
    require __DIR__.'/../vendor/autoload.php';
    $app = require __DIR__.'/../bootstrap/app.php';
    $console = $app->make(Kernel::class);
    $console->call('migrate', ['--force' => true]);
    $console->call('db:seed', ['--force' => true]);
}

require __DIR__.'/../public/index.php';
