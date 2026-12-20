<?php
/**
 * GramConnect 2.0 Login Rate Limiting Helper
 * Protects citizen and administrator login forms against brute-force attempts.
 * Uses DB `login_attempts` table when available, plus session fallback.
 */
declare(strict_types=1);

const GC_MAX_LOGIN_ATTEMPTS = 5;
const GC_LOCKOUT_SECONDS = 900; // 15 minutes

function gc_login_is_locked(PDO $pdo, string $scope, string $identifier): bool
{
    $scope = $scope === 'admin' ? 'admin' : 'citizen';
    $hash = hash('sha256', strtolower(trim($identifier)));
    $ip = gc_client_ip();

    // Session fallback check
    $sessKey = "_login_fails_{$scope}";
    $fails = $_SESSION[$sessKey] ?? [];
    if (is_array($fails)) {
        $cutoff = time() - GC_LOCKOUT_SECONDS;
        $fails = array_values(array_filter($fails, static fn($t) => is_int($t) && $t >= $cutoff));
        $_SESSION[$sessKey] = $fails;
        if (count($fails) >= GC_MAX_LOGIN_ATTEMPTS) {
            return true;
        }
    }

    if (!gc_has_table($pdo, 'login_attempts')) {
        return false;
    }
    try {
        $cutoffSql = date('Y-m-d H:i:s', time() - GC_LOCKOUT_SECONDS);
        $st = $pdo->prepare(
            'SELECT COUNT(*) FROM login_attempts
             WHERE scope = ? AND (identifier_hash = ? OR ip_address = ?) AND attempted_at >= ?'
        );
        $st->execute([$scope, $hash, $ip, $cutoffSql]);
        return (int)$st->fetchColumn() >= GC_MAX_LOGIN_ATTEMPTS;
    } catch (Throwable $e) {
        error_log('gc_login_is_locked error: ' . $e->getMessage());
        return false;
    }
}

function gc_login_record_failure(PDO $pdo, string $scope, string $identifier): void
{
    $scope = $scope === 'admin' ? 'admin' : 'citizen';
    $hash = hash('sha256', strtolower(trim($identifier)));
    $ip = gc_client_ip();

    $sessKey = "_login_fails_{$scope}";
    if (!isset($_SESSION[$sessKey]) || !is_array($_SESSION[$sessKey])) {
        $_SESSION[$sessKey] = [];
    }
    $_SESSION[$sessKey][] = time();

    if (!gc_has_table($pdo, 'login_attempts')) {
        return;
    }
    try {
        $st = $pdo->prepare(
            'INSERT INTO login_attempts (scope, identifier_hash, ip_address) VALUES (?, ?, ?)'
        );
        $st->execute([$scope, $hash, $ip]);
    } catch (Throwable $e) {
        error_log('gc_login_record_failure error: ' . $e->getMessage());
    }
}

function gc_login_clear_failures(PDO $pdo, string $scope, string $identifier): void
{
    $scope = $scope === 'admin' ? 'admin' : 'citizen';
    $hash = hash('sha256', strtolower(trim($identifier)));
    unset($_SESSION["_login_fails_{$scope}"]);

    if (!gc_has_table($pdo, 'login_attempts')) {
        return;
    }
    try {
        $st = $pdo->prepare('DELETE FROM login_attempts WHERE scope = ? AND identifier_hash = ?');
        $st->execute([$scope, $hash]);
        // Periodic cleanup of expired rows
        $cutoffSql = date('Y-m-d H:i:s', time() - GC_LOCKOUT_SECONDS * 4);
        $pdo->prepare('DELETE FROM login_attempts WHERE attempted_at < ?')->execute([$cutoffSql]);
    } catch (Throwable $e) {
        error_log('gc_login_clear_failures error: ' . $e->getMessage());
    }
}
