<?php
declare(strict_types=1);

define('GC_ALLOW_NO_DB', true);
require_once __DIR__ . '/includes/bootstrap.php';

if ($pdo instanceof PDO && !empty($_SESSION['admin_id'])) {
    gc_log_admin_activity($pdo, (int)$_SESSION['admin_id'], 'logout', 'admin', (int)$_SESSION['admin_id'], 'Administrator signed out');
}

$keepLang = gc_current_lang();
gc_destroy_session_completely();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$_SESSION['lang'] = $keepLang;
$_SESSION['lang_explicit'] = true;
gc_redirect('admin_login.php?logged_out=1');
