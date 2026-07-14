<?php
/**
 * สร้าง manifest.json แบบ dynamic สำหรับ hosting
 */
require_once __DIR__ . '/includes/app_config.php';

header('Content-Type: application/manifest+json; charset=utf-8');

$manifest = [
    'name' => 'Kage Beauty',
    'short_name' => 'Kage',
    'description' => 'ร้านเครื่องสำอาง Kage Beauty',
    'start_url' => url('index.php'),
    'scope' => url(''),
    'display' => 'standalone',
    'background_color' => '#faf8f5',
    'theme_color' => '#c9a87c',
    'orientation' => 'portrait-primary',
    'lang' => 'th',
    'icons' => [
        [
            'src' => url('assets/icons/icon.svg'),
            'sizes' => 'any',
            'type' => 'image/svg+xml',
            'purpose' => 'any',
        ],
    ],
];

echo json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
