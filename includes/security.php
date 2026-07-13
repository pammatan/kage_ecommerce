<?php

function initSecureSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_samesite', 'Lax');

        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            ini_set('session.cookie_secure', '1');
        }

        session_start();
    }
}

function setSecurityHeaders(): void
{
    if (headers_sent()) {
        return;
    }

    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

function generateCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    $token = generateCsrfToken();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
}

function verifyCsrfToken(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $token);
}

function checkLoginRateLimit(string $key, int $maxAttempts = 5, int $lockMinutes = 15): bool
{
    $now = time();
    $attempts = $_SESSION['login_attempts'][$key] ?? ['count' => 0, 'locked_until' => 0];

    if ($attempts['locked_until'] > $now) {
        return false;
    }

    if ($attempts['locked_until'] > 0 && $attempts['locked_until'] <= $now) {
        $attempts = ['count' => 0, 'locked_until' => 0];
    }

    $_SESSION['login_attempts'][$key] = $attempts;

    return $attempts['count'] < $maxAttempts;
}

function recordLoginFailure(string $key, int $maxAttempts = 5, int $lockMinutes = 15): void
{
    $attempts = $_SESSION['login_attempts'][$key] ?? ['count' => 0, 'locked_until' => 0];
    $attempts['count']++;

    if ($attempts['count'] >= $maxAttempts) {
        $attempts['locked_until'] = time() + ($lockMinutes * 60);
    }

    $_SESSION['login_attempts'][$key] = $attempts;
}

function clearLoginAttempts(string $key): void
{
    unset($_SESSION['login_attempts'][$key]);
}

function getLoginLockRemaining(string $key): int
{
    $attempts = $_SESSION['login_attempts'][$key] ?? ['locked_until' => 0];
    $remaining = ($attempts['locked_until'] ?? 0) - time();

    return max(0, $remaining);
}

function sanitizeInput(string $value): string
{
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}

function requireAdminLogin(): void
{
    if (empty($_SESSION['admin_logged_in'])) {
        header('Location: /kage_ecommerce/admin/login.php');
        exit;
    }
}
