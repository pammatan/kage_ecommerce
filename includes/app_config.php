<?php

function getHostingConfig(): array
{
    static $config = null;

    if ($config === null) {
        $path = __DIR__ . '/../config/hosting.php';
        $config = file_exists($path) ? (require $path) : [];
    }

    return is_array($config) ? $config : [];
}

function app_base_path(): string
{
    static $base = null;

    if ($base !== null) {
        return $base;
    }

    $hosting = getHostingConfig();
    if (array_key_exists('base_path', $hosting)) {
        $base = rtrim((string) $hosting['base_path'], '/');
        return $base;
    }

    $docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
    $appRoot = str_replace('\\', '/', realpath(dirname(__DIR__)) ?: '');

    if ($docRoot && $appRoot && str_starts_with($appRoot, $docRoot)) {
        $detected = rtrim(str_replace($docRoot, '', $appRoot), '/');
        $base = $detected;
        return $base;
    }

    $base = '/kage_ecommerce';
    return $base;
}

function url(string $path = ''): string
{
    $base = app_base_path();
    $path = ltrim(str_replace('\\', '/', $path), '/');

    if ($base === '') {
        return '/' . $path;
    }

    return $base . '/' . $path;
}

function is_hosting_mode(): bool
{
    return file_exists(__DIR__ . '/../config/hosting.php');
}

if (!defined('APP_BASE')) {
    define('APP_BASE', app_base_path());
}
