<?php
require_once __DIR__ . '/app_config.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/database.php';

initSecureSession();
setSecurityHeaders();

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$conn = DatabaseManager::connect();

define('DB_HOST', DatabaseManager::getActiveProfile()['host'] ?? 'localhost');
define('DB_USER', DatabaseManager::getActiveProfile()['user'] ?? 'root');
define('DB_PASS', DatabaseManager::getActiveProfile()['pass'] ?? '');
define('DB_NAME', DatabaseManager::getActiveProfile()['name'] ?? 'kage_ecommerce');
define('DB_PROFILE_ID', DatabaseManager::getActiveProfileId() ?? 'unknown');
