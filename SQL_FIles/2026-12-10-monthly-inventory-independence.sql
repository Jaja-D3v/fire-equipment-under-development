USE ems_db;

-- Creates an independent category source while preserving existing numeric IDs.
CREATE TABLE IF NOT EXISTS monthly_inventory_category_tbl (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category VARCHAR(255) NOT NULL,
    branch VARCHAR(100) NOT NULL,
    is_archived TINYINT(1) NOT NULL DEFAULT 0,
    UNIQUE KEY uq_monthly_inventory_category_branch (category, branch),
    KEY idx_monthly_inventory_category_active (is_archived, branch)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Every existing inspection category is copied with its original ID before the FK changes.
INSERT IGNORE INTO monthly_inventory_category_tbl (id, category, branch, is_archived)
SELECT id, category, branch, 0
FROM monthly_inspection_checklist_category_tbl;

-- Only the Monthly Inventory foreign key changes. Monthly Inspection tables are untouched.
ALTER TABLE monthly_inventory_tbl DROP FOREIGN KEY fk_monthly_inventory_category;
ALTER TABLE monthly_inventory_tbl
    ADD CONSTRAINT fk_monthly_inventory_category
    FOREIGN KEY (category_id) REFERENCES monthly_inventory_category_tbl(id)
    ON UPDATE CASCADE ON DELETE RESTRICT;

-- Archive history is append-only. Categories remain in the source table to preserve item relationships.
CREATE TABLE IF NOT EXISTS monthly_inventory_category_archived_tbl (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    original_category_id INT UNSIGNED NOT NULL,
    category VARCHAR(255) NOT NULL,
    branch VARCHAR(100) NOT NULL,
    archived_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    archived_by VARCHAR(255) NOT NULL,
    restored_at DATETIME NULL,
    restored_by VARCHAR(255) NULL,
    KEY idx_monthly_inventory_category_archive (original_category_id, archived_at),
    CONSTRAINT fk_monthly_inventory_archive_category
      FOREIGN KEY (original_category_id) REFERENCES monthly_inventory_category_tbl(id)
      ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
