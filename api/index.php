<?php

$storagePath = '/tmp/laravel-storage';

foreach ([
    $storagePath,
    "{$storagePath}/app",
    "{$storagePath}/app/private",
    "{$storagePath}/app/public",
    "{$storagePath}/framework",
    "{$storagePath}/framework/cache",
    "{$storagePath}/framework/cache/data",
    "{$storagePath}/framework/sessions",
    "{$storagePath}/framework/views",
    "{$storagePath}/logs",
] as $directory) {
    if (! is_dir($directory)) {
        mkdir($directory, 0777, true);
    }
}

$_ENV['LARAVEL_STORAGE_PATH'] = $storagePath;
$_SERVER['LARAVEL_STORAGE_PATH'] = $storagePath;

require __DIR__.'/../public/index.php';
