<?php
/**
 * Language Switcher Endpoint (English / ಕನ್ನಡ)
 * Persists preference in session, cookie, and DB (when authenticated & migrated).
 */
declare(strict_types=1);

define('GC_ALLOW_NO_DB', true);
require_once __DIR__ . '/includes/bootstrap.php';

$lang = (string)($_REQUEST['lang'] ?? 'en');
if (!in_array($lang, gc_supported_langs(), true)) {
    $lang = 'en';
}

$_SESSION['lang'] = $lang;
$_SESSION['lang_explicit'] = true;

$isHttps = (
    (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') ||
    ((string)($_SERVER['SERVER_PORT'] ?? '') === '443')
);
setcookie('gc_lang', $lang, [
    'expires' => time() + 60 * 60 * 24 * 365,
    'path' => '/',
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);

// Persist to DB account preference when migrated
if ($pdo instanceof PDO) {
    try {
        if (!empty($_SESSION['admin_id']) && gc_has_column($pdo, 'admins', 'preferred_lang')) {
            $pdo->prepare('UPDATE admins SET preferred_lang = ? WHERE id = ?')
                ->execute([$lang, (int)$_SESSION['admin_id']]);
        }
        if (!empty($_SESSION['user_id']) && gc_has_column($pdo, 'users', 'preferred_lang')) {
            $pdo->prepare('UPDATE users SET preferred_lang = ? WHERE id = ?')
                ->execute([$lang, (int)$_SESSION['user_id']]);
        }
    } catch (Throwable $e) {
        error_log('lang.php DB preference update error: ' . $e->getMessage());
    }
}

$next = (string)($_REQUEST['next'] ?? 'index.php');
gc_redirect(gc_is_safe_local_path($next) ? $next : 'index.php');
