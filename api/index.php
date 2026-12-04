<?php

// Siapkan direktori sementara yang writable di serverless Vercel (/tmp)
$tmpStorage = '/tmp/storage';
$tmpCache   = '/tmp/bootstrap/cache';

$dirs = [
    $tmpStorage . '/app/public',
    $tmpStorage . '/framework/cache/data',
    $tmpStorage . '/framework/sessions',
    $tmpStorage . '/framework/views',
    $tmpStorage . '/logs',
    $tmpCache,
];

foreach ($dirs as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
}

// Arahkan cache bootstrap & view Laravel ke /tmp
$_ENV['APP_PACKAGES_CACHE'] = $tmpCache . '/packages.php';
$_ENV['APP_SERVICES_CACHE'] = $tmpCache . '/services.php';
$_ENV['APP_ROUTES_CACHE']   = $tmpCache . '/routes-v7.php';
$_ENV['APP_CONFIG_CACHE']   = $tmpCache . '/config.php';
$_ENV['VIEW_COMPILED_PATH'] = $tmpStorage . '/framework/views';

// Jalankan Laravel dengan storage path diarahkan ke /tmp/storage
define('LARAVEL_START', microtime(true));

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->useStoragePath($tmpStorage);

$app->handleRequest(Illuminate\Http\Request::capture());