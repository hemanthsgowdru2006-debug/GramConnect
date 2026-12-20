<?php
/**
 * GramConnect 2.0 In-App Notifications Helper
 * Works seamlessly once `notifications` table exists (migration 001).
 * Gracefully returns empty / no-op before migration is run.
 */
declare(strict_types=1);

function gc_notify_user(PDO $pdo, int $userId, string $type, string $titleKey, string $titleText, string $messageText, ?string $link = null): void
{
    if (!gc_has_table($pdo, 'notifications')) {
        return;
    }
    try {
        $st = $pdo->prepare(
            'INSERT INTO notifications (user_id, admin_id, type, title_key, title_text, message_text, link)
             VALUES (?, NULL, ?, ?, ?, ?, ?)'
        );
        $st->execute([$userId, $type, $titleKey, $titleText, $messageText, $link]);
    } catch (Throwable $e) {
        error_log('gc_notify_user error: ' . $e->getMessage());
    }
}

function gc_notify_all_admins(PDO $pdo, string $type, string $titleKey, string $titleText, string $messageText, ?string $link = null): void
{
    if (!gc_has_table($pdo, 'notifications')) {
        return;
    }
    try {
        $admins = $pdo->query('SELECT id FROM admins')->fetchAll(PDO::FETCH_COLUMN);
        if (!$admins) {
            return;
        }
        $st = $pdo->prepare(
            'INSERT INTO notifications (user_id, admin_id, type, title_key, title_text, message_text, link)
             VALUES (NULL, ?, ?, ?, ?, ?, ?)'
        );
        foreach ($admins as $adminId) {
            $st->execute([(int)$adminId, $type, $titleKey, $titleText, $messageText, $link]);
        }
    } catch (Throwable $e) {
        error_log('gc_notify_all_admins error: ' . $e->getMessage());
    }
}

function gc_notify_all_users(PDO $pdo, string $type, string $titleKey, string $titleText, string $messageText, ?string $link = null): void
{
    if (!gc_has_table($pdo, 'notifications')) {
        return;
    }
    try {
        $users = $pdo->query('SELECT id FROM users')->fetchAll(PDO::FETCH_COLUMN);
        if (!$users) {
            return;
        }
        $st = $pdo->prepare(
            'INSERT INTO notifications (user_id, admin_id, type, title_key, title_text, message_text, link)
             VALUES (?, NULL, ?, ?, ?, ?, ?)'
        );
        foreach ($users as $uid) {
            $st->execute([(int)$uid, $type, $titleKey, $titleText, $messageText, $link]);
        }
    } catch (Throwable $e) {
        error_log('gc_notify_all_users error: ' . $e->getMessage());
    }
}

function gc_get_user_notifications(PDO $pdo, int $userId, int $limit = 15): array
{
    if (!gc_has_table($pdo, 'notifications')) {
        return [];
    }
    try {
        $limit = max(1, min(50, $limit));
        $st = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT {$limit}");
        $st->execute([$userId]);
        return $st->fetchAll();
    } catch (Throwable $e) {
        error_log('gc_get_user_notifications error: ' . $e->getMessage());
        return [];
    }
}

function gc_get_admin_notifications(PDO $pdo, int $adminId, int $limit = 15): array
{
    if (!gc_has_table($pdo, 'notifications')) {
        return [];
    }
    try {
        $limit = max(1, min(50, $limit));
        $st = $pdo->prepare("SELECT * FROM notifications WHERE admin_id = ? ORDER BY created_at DESC, id DESC LIMIT {$limit}");
        $st->execute([$adminId]);
        return $st->fetchAll();
    } catch (Throwable $e) {
        error_log('gc_get_admin_notifications error: ' . $e->getMessage());
        return [];
    }
}

function gc_count_unread_user_notifications(PDO $pdo, int $userId): int
{
    if (!gc_has_table($pdo, 'notifications')) {
        return 0;
    }
    try {
        $st = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
        $st->execute([$userId]);
        return (int)$st->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

function gc_count_unread_admin_notifications(PDO $pdo, int $adminId): int
{
    if (!gc_has_table($pdo, 'notifications')) {
        return 0;
    }
    try {
        $st = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE admin_id = ? AND is_read = 0');
        $st->execute([$adminId]);
        return (int)$st->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}
