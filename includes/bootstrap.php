<?php
/**
 * GramConnect 2.0 Core Bootstrap
 * Centralizes UTF-8 configuration, security headers, safe sessions,
 * optional .env loading, PDO initialization, and core helper loading.
 */
declare(strict_types=1);

if (defined('GC_BOOTSTRAPPED')) {
    return;
}
define('GC_BOOTSTRAPPED', true);
define('GC_ROOT', dirname(__DIR__));
define('GC_UPLOAD_AVATAR_DIR', GC_ROOT . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'avatars');
define('GC_APP_VERSION', '2.0.0');

// Load optional .env file ONLY for keys not already set in the environment
(static function (): void {
    $envPath = GC_ROOT . DIRECTORY_SEPARATOR . '.env';
    if (!is_file($envPath) || !is_readable($envPath)) {
        return;
    }
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!is_array($lines)) {
        return;
    }
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $val] = explode('=', $line, 2);
        $key = trim($key);
        $val = trim($val);
        if ($key === '' || !preg_match('/^[A-Z0-9_]+$/', $key)) {
            continue;
        }
        if (getenv($key) !== false) {
            continue; // System environment variable always wins
        }
        if (strlen($val) >= 2 && (
            ($val[0] === '"' && $val[strlen($val) - 1] === '"') ||
            ($val[0] === "'" && $val[strlen($val) - 1] === "'")
        )) {
            $val = substr($val, 1, -1);
        }
        putenv("$key=$val");
        $_ENV[$key] = $val;
    }
})();

// Error reporting: log internally, never expose stack traces/secrets to users
$gcAppEnv = strtolower((string)(getenv('GRAMCONNECT_APP_ENV') ?: 'production'));
ini_set('display_errors', $gcAppEnv === 'development' ? '1' : '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

// UTF-8 & default timezone (India Standard Time for Gram Panchayat governance)
ini_set('default_charset', 'UTF-8');
date_default_timezone_set('Asia/Kolkata');

// Security headers (when running under HTTP SAPI)
if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('Content-Type: text/html; charset=UTF-8');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(self), microphone=(), geolocation=()');
    header('X-XSS-Protection: 1; mode=block');
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com https://unpkg.com; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com data:; img-src 'self' data: blob:; connect-src 'self'; media-src 'self' blob:; worker-src 'self' blob:; frame-ancestors 'self'; base-uri 'self'; form-action 'self';");
}

// Strict, secure session configuration
if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    $isHttps = (
        (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') ||
        ((string)($_SERVER['SERVER_PORT'] ?? '') === '443') ||
        (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https') ||
        ((string)(getenv('GRAMCONNECT_FORCE_SECURE_COOKIES') ?: '0') === '1')
    );

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    if ($isHttps) {
        ini_set('session.cookie_secure', '1');
    }

    session_name('GRAMCONNECTSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Load core helper modules
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/i18n.php';
require_once __DIR__ . '/schema.php';
require_once __DIR__ . '/notifications.php';
require_once __DIR__ . '/audit.php';
require_once __DIR__ . '/rate_limit.php';

// Connect to MySQL using environment variables (never hardcoded secrets)
$gcDbHost = (string)(getenv('GRAMCONNECT_DB_HOST') ?: '127.0.0.1');
$gcDbPort = (string)(getenv('GRAMCONNECT_DB_PORT') ?: '3306');
$gcDbName = (string)(getenv('GRAMCONNECT_DB_NAME') ?: 'gramconnect');
$gcDbUser = (string)(getenv('GRAMCONNECT_DB_USER') ?: 'gramconnect_app');
$gcDbPass = getenv('GRAMCONNECT_DB_PASSWORD');

$GLOBALS['gc_db_error'] = false;
$pdo = null;

if ($gcDbPass === false) {
    error_log('GramConnect: GRAMCONNECT_DB_PASSWORD environment variable is not set.');
    $GLOBALS['gc_db_error'] = true;
} else {
    try {
        $dsn = "mysql:host={$gcDbHost};port={$gcDbPort};dbname={$gcDbName};charset=utf8mb4";
        $pdo = new PDO(
            $dsn,
            $gcDbUser,
            (string)$gcDbPass,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
            ]
        );
    } catch (PDOException $e) {
        error_log('GramConnect DB connection error: ' . $e->getMessage());
        $GLOBALS['gc_db_error'] = true;
    }
}

if ($GLOBALS['gc_db_error'] && !defined('GC_ALLOW_NO_DB')) {
    if (PHP_SAPI !== 'cli') {
        http_response_code(503);
    }
    $lang = gc_current_lang();
    echo '<!doctype html><html lang="' . gc_e($lang) . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>GramConnect</title><link rel="stylesheet" href="assets/css/app.css"></head><body>';
    echo '<main class="container" style="max-width:640px;margin:60px auto;"><div class="panel" style="text-align:center;padding:40px 28px;">';
    echo '<div class="brand-mark" style="margin:0 auto 16px;">G</div>';
    echo '<h1>' . gc_e(t('db_error_title')) . '</h1>';
    echo '<p class="muted">' . gc_e(t('db_error_message')) . '</p>';
    echo '</div></main></body></html>';
    exit;
}

// Sync preferred language from logged-in account once per session if available
if ($pdo instanceof PDO && PHP_SAPI !== 'cli' && empty($_SESSION['lang_explicit'])) {
    try {
        if (!empty($_SESSION['admin_id']) && gc_has_column($pdo, 'admins', 'preferred_lang')) {
            $st = $pdo->prepare('SELECT preferred_lang FROM admins WHERE id = ?');
            $st->execute([(int)$_SESSION['admin_id']]);
            $dbLang = $st->fetchColumn();
            if ($dbLang === 'en' || $dbLang === 'kn') {
                $_SESSION['lang'] = $dbLang;
            }
        } elseif (!empty($_SESSION['user_id']) && gc_has_column($pdo, 'users', 'preferred_lang')) {
            $st = $pdo->prepare('SELECT preferred_lang FROM users WHERE id = ?');
            $st->execute([(int)$_SESSION['user_id']]);
            $dbLang = $st->fetchColumn();
            if ($dbLang === 'en' || $dbLang === 'kn') {
                $_SESSION['lang'] = $dbLang;
            }
        }
    } catch (Throwable $e) {
        error_log('GramConnect lang sync warning: ' . $e->getMessage());
    }
}
