<?php
/**
 * GramConnect 2.0 Admin Activity Audit Log Helper
 */
declare(strict_types=1);

function gc_log_admin_activity(PDO $pdo, int $adminId, string $action, ?string $entityType = null, ?int $entityId = null, ?string $details = null): void
{
    if (!gc_has_table($pdo, 'admin_activity_logs')) {
        return;
    }
    try {
        $st = $pdo->prepare(
            'INSERT INTO admin_activity_logs (admin_id, action, entity_type, entity_id, details, ip_address)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $st->execute([
            $adminId,
            gc_substr($action, 0, 80),
            $entityType !== null ? gc_substr($entityType, 0, 40) : null,
            $entityId,
            $details !== null ? gc_substr($details, 0, 500) : null,
            gc_client_ip(),
        ]);
    } catch (Throwable $e) {
        error_log('gc_log_admin_activity error: ' . $e->getMessage());
    }
}

function gc_get_admin_activity(PDO $pdo, int $adminId, int $limit = 20): array
{
    if (!gc_has_table($pdo, 'admin_activity_logs')) {
        return [];
    }
    try {
        $limit = max(1, min(100, $limit));
        $st = $pdo->prepare(
            "SELECT * FROM admin_activity_logs WHERE admin_id = ? ORDER BY created_at DESC, id DESC LIMIT {$limit}"
        );
        $st->execute([$adminId]);
        return $st->fetchAll();
    } catch (Throwable $e) {
        error_log('gc_get_admin_activity error: ' . $e->getMessage());
        return [];
    }
}
