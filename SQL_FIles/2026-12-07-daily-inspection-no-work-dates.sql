USE ems_db;

CREATE TABLE IF NOT EXISTS daily_inspection_no_work_dates (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    category_id INT UNSIGNED NOT NULL,
    branch VARCHAR(100) NOT NULL,
    location VARCHAR(255) NOT NULL,
    no_work_date DATE NOT NULL,
    reason VARCHAR(1000) NOT NULL,
    created_by VARCHAR(50) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by VARCHAR(50) DEFAULT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_daily_no_work_scope_date (category_id, branch, location, no_work_date),
    KEY idx_daily_no_work_calendar (branch, location, no_work_date),
    CONSTRAINT fk_daily_no_work_category
        FOREIGN KEY (category_id) REFERENCES daily_inspection_category_tbl(category_id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
