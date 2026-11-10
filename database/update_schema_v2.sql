-- update_schema_v2.sql
-- Idempotent: safe to run multiple times

-- Add category_id if not exists
SET @col_exists = (SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE()
    AND table_name = 'budget_allocations'
    AND column_name = 'category_id');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE budget_allocations ADD COLUMN category_id INT DEFAULT NULL', 'SELECT "category_id column already exists"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add foreign key if not exists
SET @fk_exists = (SELECT COUNT(*) FROM information_schema.table_constraints
    WHERE table_schema = DATABASE()
    AND table_name = 'budget_allocations'
    AND constraint_name = 'fk_allocation_category');
SET @sql = IF(@fk_exists = 0, 'ALTER TABLE budget_allocations ADD CONSTRAINT fk_allocation_category FOREIGN KEY (category_id) REFERENCES categories(id)', 'SELECT "fk_allocation_category constraint already exists"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add is_deleted if not exists
SET @col_exists = (SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE()
    AND table_name = 'budget_allocations'
    AND column_name = 'is_deleted');
SET @sql = IF(@col_exists = 0, 'ALTER TABLE budget_allocations ADD COLUMN is_deleted BOOLEAN DEFAULT 0', 'SELECT "is_deleted column already exists"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
