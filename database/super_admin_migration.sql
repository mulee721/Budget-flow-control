-- =============================================================
-- BudgetFlow Super Admin Migration
-- Run once against budgetflow_db
-- =============================================================
USE budgetflow_db;

-- 1. Add role column if missing (values: super_admin | admin | user | suspended)
SET @col := (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='role');
SET @sql := IF(@col=0,
    "ALTER TABLE users ADD COLUMN role VARCHAR(20) NOT NULL DEFAULT 'user' AFTER password",
    "SELECT 'role column already exists'");
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- 2. Add email column if missing
SET @col := (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='email');
SET @sql := IF(@col=0,
    "ALTER TABLE users ADD COLUMN email VARCHAR(120) DEFAULT NULL AFTER role",
    "SELECT 'email column already exists'");
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- 3. Add status column if missing  (active | inactive)
SET @col := (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='status');
SET @sql := IF(@col=0,
    "ALTER TABLE users ADD COLUMN status VARCHAR(20) NOT NULL DEFAULT 'active' AFTER email",
    "SELECT 'status column already exists'");
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- 4. Migrate old 'suspended' role to status=inactive + role=user
UPDATE users SET status='inactive', role='user' WHERE role='suspended';
-- Migrate old 'admin' role to plain 'admin' (keep as is)

-- 5. activity_log table (create if missing)
CREATE TABLE IF NOT EXISTS activity_log (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    admin_id   INT NOT NULL,
    action     VARCHAR(255) NOT NULL,
    target     VARCHAR(255) DEFAULT NULL,
    detail     TEXT         DEFAULT NULL,
    ip_address VARCHAR(45)  DEFAULT NULL,
    created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 6. user_settings table (create if missing)
CREATE TABLE IF NOT EXISTS user_settings (
    id       INT AUTO_INCREMENT PRIMARY KEY,
    user_id  INT NOT NULL UNIQUE,
    theme    VARCHAR(10)  DEFAULT 'dark',
    currency VARCHAR(10)  DEFAULT 'ETB',
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 7. system_settings table (global key-value store)
CREATE TABLE IF NOT EXISTS system_settings (
    `key`   VARCHAR(60)  NOT NULL PRIMARY KEY,
    `value` TEXT         DEFAULT NULL
);
INSERT IGNORE INTO system_settings (`key`,`value`) VALUES
('app_name',         'BudgetFlow'),
('default_currency', 'ETB'),
('maintenance_mode', '0'),
('allow_registration','0');

-- 8. savings_goals table (create if missing)
CREATE TABLE IF NOT EXISTS savings_goals (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT            NOT NULL,
    name         VARCHAR(100)   NOT NULL,
    target_amount DECIMAL(12,2) NOT NULL,
    current_amount DECIMAL(12,2) DEFAULT 0,
    deadline     DATE           DEFAULT NULL,
    created_at   TIMESTAMP      DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 9. budgets table (create if missing)
CREATE TABLE IF NOT EXISTS budgets (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT            NOT NULL,
    category_id INT            NOT NULL,
    amount      DECIMAL(12,2)  NOT NULL,
    month       DATE           NOT NULL,
    created_at  TIMESTAMP      DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_budget (user_id, category_id, month),
    FOREIGN KEY (user_id)     REFERENCES users(id)       ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id)
);

-- 10. notifications table (create if missing)
CREATE TABLE IF NOT EXISTS notifications (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT          NOT NULL,
    message    TEXT         NOT NULL,
    type       VARCHAR(30)  DEFAULT 'info',
    is_read    TINYINT(1)   DEFAULT 0,
    created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 11. categories: add icon/color/archived if missing
SET @col := (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='categories' AND COLUMN_NAME='icon');
SET @sql := IF(@col=0, "ALTER TABLE categories ADD COLUMN icon VARCHAR(10) DEFAULT '📁'",
    "SELECT 'icon exists'");
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @col := (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='categories' AND COLUMN_NAME='color');
SET @sql := IF(@col=0, "ALTER TABLE categories ADD COLUMN color VARCHAR(20) DEFAULT '#6366f1'",
    "SELECT 'color exists'");
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @col := (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='categories' AND COLUMN_NAME='archived');
SET @sql := IF(@col=0, "ALTER TABLE categories ADD COLUMN archived TINYINT(1) DEFAULT 0",
    "SELECT 'archived exists'");
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SELECT 'Migration complete. Now run setup_super_admin.php to seed the super admin account.' AS result;
