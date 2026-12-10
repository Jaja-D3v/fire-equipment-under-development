USE ems_db;

-- Item-level archive history. Active items stay in monthly_inventory_tbl until archived.
CREATE TABLE IF NOT EXISTS monthly_inventory_archived_tbl (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    original_inventory_id INT UNSIGNED NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    code VARCHAR(100) NOT NULL,
    location VARCHAR(255) NOT NULL,
    remarks TEXT NULL,
    type VARCHAR(100) NULL,
    date_replaced DATE NULL,
    date_installed DATE NULL,
    condition_status VARCHAR(50) NULL,
    archived_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    archived_by VARCHAR(255) NOT NULL,
    restored_at DATETIME NULL,
    restored_by VARCHAR(255) NULL,
    KEY idx_monthly_inventory_archive_category (category_id, restored_at),
    KEY idx_monthly_inventory_archive_original (original_inventory_id),
    CONSTRAINT fk_monthly_inventory_item_archive_category
      FOREIGN KEY (category_id) REFERENCES monthly_inventory_category_tbl(id)
      ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
