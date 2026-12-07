-- Daily Inspection category master and category-to-parameter migration.
-- Target: ems_db / MariaDB 10.4.32
--
-- Prerequisites:
--   1. Take a full logical backup of ems_db.
--   2. Run the preflight queries below. Do not continue if either count is non-zero.
--   3. Run this script once, in the stated order.
--
-- This migration intentionally retains the legacy text category columns in
-- daily_parameter_tbl and daily_inspection_roster_tbl. Existing history and
-- integrations continue to use those values while category_id becomes the
-- authoritative parameter-to-category relationship.

USE ems_db;

-- Preflight: both counts must be 0 before executing the DDL below.
SELECT COUNT(*) AS parameters_without_branch_or_category
FROM daily_parameter_tbl
WHERE TRIM(branch) = '' OR TRIM(category) = '';

SELECT COUNT(*) AS roster_rows_with_missing_parameter
FROM daily_inspection_roster_tbl AS r
LEFT JOIN daily_parameter_tbl AS p ON p.id = r.parameter_id
WHERE p.id IS NULL;

-- Category QR codes are deterministic database identifiers. The application
-- will use these values as category QR payloads in a later frontend/QR phase.
CREATE TABLE daily_inspection_category_tbl (
    category_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    category VARCHAR(100) NOT NULL,
    branch VARCHAR(100) NOT NULL,
    qr_code VARCHAR(64) DEFAULT NULL,
    active TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (category_id),
    UNIQUE KEY uq_daily_inspection_category_branch_name (branch, category),
    UNIQUE KEY uq_daily_inspection_category_branch_qr (branch, qr_code),
    KEY idx_daily_inspection_category_branch_active (branch, active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Backfill one category master record for each existing branch/category pair.
INSERT INTO daily_inspection_category_tbl (branch, category, active)
SELECT DISTINCT p.branch, p.category, 1
FROM daily_parameter_tbl AS p
LEFT JOIN daily_inspection_category_tbl AS c
    ON c.branch = p.branch AND c.category = p.category
WHERE c.category_id IS NULL;

-- Assign deterministic, globally unique category payloads after category IDs
-- have been allocated. Example: DIC-000001.
UPDATE daily_inspection_category_tbl
SET qr_code = CONCAT('DIC-', LPAD(category_id, 6, '0'))
WHERE qr_code IS NULL;

ALTER TABLE daily_inspection_category_tbl
    MODIFY COLUMN qr_code VARCHAR(64) NOT NULL;

-- Keep category_id nullable until every existing parameter has been mapped.
ALTER TABLE daily_parameter_tbl
    ADD COLUMN category_id INT UNSIGNED NULL AFTER category,
    ADD KEY idx_daily_parameter_category_id (category_id),
    ADD CONSTRAINT fk_daily_parameter_category
        FOREIGN KEY (category_id)
        REFERENCES daily_inspection_category_tbl (category_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT;

UPDATE daily_parameter_tbl AS p
INNER JOIN daily_inspection_category_tbl AS c
    ON c.branch = p.branch
   AND c.category = p.category
SET p.category_id = c.category_id
WHERE p.category_id IS NULL;

-- Do not execute this statement if this query returns any rows.
SELECT p.id, p.branch, p.category
FROM daily_parameter_tbl AS p
WHERE p.category_id IS NULL;

ALTER TABLE daily_parameter_tbl
    MODIFY COLUMN category_id INT UNSIGNED NOT NULL;

-- One category inspection transaction must be able to link to multiple
-- parameter roster rows. Add a normal FK-supporting index before removing the
-- old uniqueness restriction; no transaction or roster records are changed.
ALTER TABLE daily_inspection_roster_tbl
    ADD KEY idx_roster_transaction (transaction_id);

ALTER TABLE daily_inspection_roster_tbl
    DROP INDEX uq_roster_transaction;

-- Post-migration validation.
SELECT COUNT(*) AS unmapped_parameters
FROM daily_parameter_tbl
WHERE category_id IS NULL;

SELECT c.branch, c.category, c.qr_code, COUNT(p.id) AS parameter_count
FROM daily_inspection_category_tbl AS c
LEFT JOIN daily_parameter_tbl AS p ON p.category_id = c.category_id
GROUP BY c.category_id, c.branch, c.category, c.qr_code
ORDER BY c.branch, c.category;

SELECT transaction_id, COUNT(*) AS roster_rows
FROM daily_inspection_roster_tbl
WHERE transaction_id IS NOT NULL
GROUP BY transaction_id
ORDER BY transaction_id;

-- Rollback (only after restoring the pre-migration backup if production data
-- has been written using category_id):
-- ALTER TABLE daily_inspection_roster_tbl
--     ADD UNIQUE KEY uq_roster_transaction (transaction_id),
--     DROP INDEX idx_roster_transaction;
-- ALTER TABLE daily_parameter_tbl DROP FOREIGN KEY fk_daily_parameter_category;
-- ALTER TABLE daily_parameter_tbl DROP INDEX idx_daily_parameter_category_id;
-- ALTER TABLE daily_parameter_tbl DROP COLUMN category_id;
-- DROP TABLE daily_inspection_category_tbl;
