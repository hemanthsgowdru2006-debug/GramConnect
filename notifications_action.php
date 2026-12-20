<?php
/**
 * Notifications Action Endpoint (Mark all read / mark single read)
 * CSRF protected and strictly scoped to current authenticated user or admin.
 */
declare(strict_types=1);

require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    gc_redirect('index.php');
}

if (!gc_verify_csrf()) {
    gc_flash('error', t('csrf_error'));
    gc_redirect('index.php');
}

$scope = (string)($_POST['scope'] ?? 'citizen');
$next = (string)($_POST['next'] ?? ($scope === 'admin' ? 'admin.php' : 'dashboard.php'));

if (gc_has_table($pdo, 'notifications')) {
    try {
        if ($scope === 'admin' && !empty($_SESSION['admin_id'])) {
            $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE admin_id = ?')
                ->execute([(int)$_SESSION['admin_id']]);
            gc_flash('success', t('notif_marked_read'));
        } elseif ($scope === 'citizen' && !empty($_SESSION['user_id'])) {
            $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')
                ->execute([(int)$_SESSION['user_id']]);
            gc_flash('success', t('notif_marked_read'));
        }
    } catch (Throwable $e) {
        error_log('notifications_action error: ' . $e->getMessage());
    }
}

gc_redirect(gc_is_safe_local_path($next) ? $next : 'index.php');
