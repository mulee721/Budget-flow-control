-- update_schema_v3.sql
-- Run this to add all new tables and columns for the improved dashboard.
-- Safe to run on an existing database (uses IF NOT EXISTS / conditional logic).

-- ── 1. Add role column to users ──────────────────────────────────────────────
SET @col = (SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name = 'role');
SET @sql = IF(@col = 0,
    "ALTER TABLE users ADD COLUMN role ENUM('user','admin') NOT NULL DEFAULT 'user'",
    "SELECT 'users.role already exists'");
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- ── 2. Add recurring columns to transactions ─────────────────────────────────
SET @col = (SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'transactions' AND column_name = 'is_recurring');
SET @sql = IF(@col = 0,
    "ALTER TABLE transactions ADD COLUMN is_recurring BOOLEAN NOT NULL DEFAULT 0",
    "SELECT 'transactions.is_recurring already exists'");
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @col = (SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'transactions' AND column_name = 'recurrence_interval');
SET @sql = IF(@col = 0,
    "ALTER TABLE transactions ADD COLUMN recurrence_interval ENUM('weekly','monthly','yearly') DEFAULT NULL",
    "SELECT 'transactions.recurrence_interval already exists'");
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- ── 3. Monthly category budgets ──────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS budgets (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    category_id INT NOT NULL,
    amount      DECIMAL(10,2) NOT NULL,
    month       DATE NOT NULL COMMENT 'First day of the budget month (YYYY-MM-01)',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_user_cat_month (user_id, category_id, month),
    FOREIGN KEY (user_id)     REFERENCES users(id)      ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
);

-- ── 4. Savings goals ─────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS savings_goals (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT NOT NULL,
    name         VARCHAR(100) NOT NULL,
    target_amount DECIMAL(10,2) NOT NULL,
    saved_amount  DECIMAL(10,2) NOT NULL DEFAULT 0,
    deadline     DATE DEFAULT NULL,
    color        VARCHAR(7)  NOT NULL DEFAULT '#6366f1',
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ── 5. Notifications ─────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS notifications (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    message    VARCHAR(255) NOT NULL,
    type       ENUM('warning','success','info') NOT NULL DEFAULT 'info',
    is_read    BOOLEAN NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ── 6. Admin activity log ────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS activity_log (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    admin_id   INT NOT NULL,
    action     VARCHAR(100) NOT NULL,
    target     VARCHAR(255) DEFAULT NULL COMMENT 'e.g. user:42 or category:7',
    detail     TEXT DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ── 7. User settings ─────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS user_settings (
    user_id              INT PRIMARY KEY,
    currency             VARCHAR(10)  NOT NULL DEFAULT 'ETB',
    theme                ENUM('light','dark') NOT NULL DEFAULT 'dark',
    notify_budget_80     BOOLEAN NOT NULL DEFAULT 1,
    notify_budget_100    BOOLEAN NOT NULL DEFAULT 1,
    notify_goal_reached  BOOLEAN NOT NULL DEFAULT 1,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ── 8. Add icon, color, archived to categories ───────────────────────────────
SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='categories' AND column_name='icon');
SET @sql = IF(@col=0,"ALTER TABLE categories ADD COLUMN icon VARCHAR(10) DEFAULT '📁'","SELECT 'categories.icon exists'");
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='categories' AND column_name='color');
SET @sql = IF(@col=0,"ALTER TABLE categories ADD COLUMN color VARCHAR(7) DEFAULT '#6366f1'","SELECT 'categories.color exists'");
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @col = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='categories' AND column_name='archived');
SET @sql = IF(@col=0,"ALTER TABLE categories ADD COLUMN archived BOOLEAN DEFAULT 0","SELECT 'categories.archived exists'");
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
