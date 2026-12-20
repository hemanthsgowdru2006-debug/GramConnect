-- GramConnect 2.0 Safe Idempotent Upgrade Migration (001)
-- Target: MySQL 8.4+ / database `gramconnect`
-- SAFETY:
--   - NEVER drops tables
--   - NEVER deletes or truncates existing rows
--   - Safe to re-run multiple times (checks information_schema before ALTER)
--   - Preserves all existing foreign keys, users, admins, complaints, schemes, announcements
--
-- BEFORE RUNNING:
--   mysqldump -u root -p --single-transaction --routines --triggers gramconnect > gramconnect_backup.sql
--
-- APPLY WITH:
--   mysql -u root -p gramconnect < database/migrations/001_gramconnect_2_0.sql

SET NAMES utf8mb4;
USE gramconnect;

-- Ensure database default charset/collation supports Kannada (utf8mb4)
ALTER DATABASE gramconnect CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Ensure existing tables use utf8mb4_unicode_ci (preserves all data)
ALTER TABLE users CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE admins CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE complaints CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE schemes CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE announcements CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Helper procedure for safe conditional column additions
DROP PROCEDURE IF EXISTS gc_add_column_if_missing;
DELIMITER $$
CREATE PROCEDURE gc_add_column_if_missing(
    IN p_table VARCHAR(64),
    IN p_column VARCHAR(64),
    IN p_definition TEXT
)
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = p_table
          AND COLUMN_NAME = p_column
    ) THEN
        SET @sql_stmt = CONCAT('ALTER TABLE `', p_table, '` ADD COLUMN `', p_column, '` ', p_definition);
        PREPARE stmt FROM @sql_stmt;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END$$
DELIMITER ;

-- Helper procedure for safe conditional index additions
DROP PROCEDURE IF EXISTS gc_add_index_if_missing;
DELIMITER $$
CREATE PROCEDURE gc_add_index_if_missing(
    IN p_table VARCHAR(64),
    IN p_index VARCHAR(64),
    IN p_columns VARCHAR(255)
)
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = p_table
          AND INDEX_NAME = p_index
    ) THEN
        SET @sql_stmt = CONCAT('ALTER TABLE `', p_table, '` ADD INDEX `', p_index, '` (', p_columns, ')');
        PREPARE stmt FROM @sql_stmt;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END$$
DELIMITER ;

-- 1) Users table enhancements (avatars + language preference + updated_at)
CALL gc_add_column_if_missing('users', 'avatar', 'VARCHAR(100) NULL DEFAULT NULL AFTER `village`');
CALL gc_add_column_if_missing('users', 'preferred_lang', 'ENUM(''en'',''kn'') NOT NULL DEFAULT ''en'' AFTER `avatar`');
CALL gc_add_column_if_missing('users', 'updated_at', 'TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`');

-- 2) Admins table enhancements (avatars + language preference + updated_at + last_login_at)
CALL gc_add_column_if_missing('admins', 'avatar', 'VARCHAR(100) NULL DEFAULT NULL AFTER `email`');
CALL gc_add_column_if_missing('admins', 'preferred_lang', 'ENUM(''en'',''kn'') NOT NULL DEFAULT ''en'' AFTER `avatar`');
CALL gc_add_column_if_missing('admins', 'last_login_at', 'TIMESTAMP NULL DEFAULT NULL AFTER `created_at`');
CALL gc_add_column_if_missing('admins', 'updated_at', 'TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `last_login_at`');

-- 3) Complaints table enhancements (admin_remarks + updated_at + resolved_at)
CALL gc_add_column_if_missing('complaints', 'admin_remarks', 'TEXT NULL DEFAULT NULL AFTER `status`');
CALL gc_add_column_if_missing('complaints', 'updated_at', 'TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`');
CALL gc_add_column_if_missing('complaints', 'resolved_at', 'TIMESTAMP NULL DEFAULT NULL AFTER `updated_at`');

-- 4) Schemes table enhancements (created_at + updated_at)
CALL gc_add_column_if_missing('schemes', 'created_at', 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER `eligibility`');
CALL gc_add_column_if_missing('schemes', 'updated_at', 'TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`');

-- 5) Announcements table enhancements (updated_at)
CALL gc_add_column_if_missing('announcements', 'updated_at', 'TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`');

-- 6) Helpful performance indexes
CALL gc_add_index_if_missing('complaints', 'idx_complaints_status', '`status`');
CALL gc_add_index_if_missing('complaints', 'idx_complaints_type', '`complaint_type`');
CALL gc_add_index_if_missing('complaints', 'idx_complaints_user_created', '`user_id`, `created_at`');
CALL gc_add_index_if_missing('users', 'idx_users_village', '`village`');
CALL gc_add_index_if_missing('announcements', 'idx_announcements_created', '`created_at`');

-- 7) Complaint status history table
CREATE TABLE IF NOT EXISTS complaint_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    complaint_id INT NOT NULL,
    old_status ENUM('Pending','In Progress','Resolved','Rejected') NULL DEFAULT NULL,
    new_status ENUM('Pending','In Progress','Resolved','Rejected') NOT NULL,
    remarks TEXT NULL DEFAULT NULL,
    changed_by_admin_id INT NULL DEFAULT NULL,
    changed_by_role ENUM('citizen','admin','system') NOT NULL DEFAULT 'system',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ch_complaint (complaint_id, created_at),
    CONSTRAINT fk_ch_complaint FOREIGN KEY (complaint_id) REFERENCES complaints(id) ON DELETE CASCADE,
    CONSTRAINT fk_ch_admin FOREIGN KEY (changed_by_admin_id) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8) In-app notifications table
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL DEFAULT NULL,
    admin_id INT NULL DEFAULT NULL,
    type VARCHAR(40) NOT NULL,
    title_key VARCHAR(100) NULL DEFAULT NULL,
    title_text VARCHAR(200) NOT NULL,
    message_text TEXT NOT NULL,
    link VARCHAR(255) NULL DEFAULT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_notif_user (user_id, is_read, created_at),
    INDEX idx_notif_admin (admin_id, is_read, created_at),
    CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_notif_admin FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9) Admin activity audit log table
CREATE TABLE IF NOT EXISTS admin_activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NULL DEFAULT NULL,
    action VARCHAR(80) NOT NULL,
    entity_type VARCHAR(40) NULL DEFAULT NULL,
    entity_id INT NULL DEFAULT NULL,
    details VARCHAR(500) NULL DEFAULT NULL,
    ip_address VARCHAR(45) NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_aal_admin_created (admin_id, created_at),
    CONSTRAINT fk_aal_admin FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10) Login rate-limiting table
CREATE TABLE IF NOT EXISTS login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    scope ENUM('citizen','admin') NOT NULL,
    identifier_hash CHAR(64) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_la_lookup (scope, identifier_hash, attempted_at),
    INDEX idx_la_ip (scope, ip_address, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11) Seed initial complaint_history entries for existing complaints that have none yet
INSERT INTO complaint_history (complaint_id, old_status, new_status, remarks, changed_by_role, created_at)
SELECT c.id, NULL, c.status, 'Existing record preserved from GramConnect 1.0', 'system', c.created_at
FROM complaints c
LEFT JOIN complaint_history h ON h.complaint_id = c.id
WHERE h.id IS NULL;

-- 12) Schema version tracking table
CREATE TABLE IF NOT EXISTS schema_migrations (
    version VARCHAR(100) PRIMARY KEY,
    applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO schema_migrations (version) VALUES ('001_gramconnect_2_0');

-- Clean up temporary helper procedures
DROP PROCEDURE IF EXISTS gc_add_column_if_missing;
DROP PROCEDURE IF EXISTS gc_add_index_if_missing;
