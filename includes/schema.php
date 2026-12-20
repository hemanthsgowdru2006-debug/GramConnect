<?php
/**
 * GramConnect 2.0 Runtime Schema Capability Detector
 * Safely detects whether optional GramConnect 2.0 migration tables/columns exist
 * so the application remains 100% functional both BEFORE and AFTER running
 * database/migrations/001_gramconnect_2_0.sql.
 */
declare(strict_types=1);

function gc_has_table(PDO $pdo, string $table): bool
{
    static $cache = [];
    $key = $table;
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $table)) {
        return $cache[$key] = false;
    }
    try {
        $st = $pdo->prepare(
            'SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1'
        );
        $st->execute([$table]);
        $cache[$key] = (bool)$st->fetchColumn();
    } catch (Throwable $e) {
        error_log('gc_has_table error: ' . $e->getMessage());
        $cache[$key] = false;
    }
    return $cache[$key];
}

function gc_has_column(PDO $pdo, string $table, string $column): bool
{
    static $cache = [];
    $key = $table . '.' . $column;
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $table) || !preg_match('/^[a-zA-Z0-9_]+$/', $column)) {
        return $cache[$key] = false;
    }
    try {
        $st = $pdo->prepare(
            'SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1'
        );
        $st->execute([$table, $column]);
        $cache[$key] = (bool)$st->fetchColumn();
    } catch (Throwable $e) {
        error_log('gc_has_column error: ' . $e->getMessage());
        $cache[$key] = false;
    }
    return $cache[$key];
}
