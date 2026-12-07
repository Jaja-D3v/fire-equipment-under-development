-- Daily Inspection category location support.
-- Existing categories are preserved as "Unspecified" because a category may
-- already contain parameters from more than one physical parameter location.
USE ems_db;

-- Preflight: must return no rows before the unique-key change.
SELECT branch, 'Unspecified' AS location, category, COUNT(*) AS duplicate_count
FROM daily_inspection_category_tbl
GROUP BY branch, category
HAVING COUNT(*) > 1;

ALTER TABLE daily_inspection_category_tbl
    ADD COLUMN location VARCHAR(255) NOT NULL DEFAULT 'Unspecified' AFTER branch;

ALTER TABLE daily_inspection_category_tbl
    DROP INDEX uq_daily_inspection_category_branch_name,
    ADD UNIQUE KEY uq_daily_inspection_category_branch_location_name (branch, location, category),
    ADD KEY idx_daily_inspection_category_branch_location_active (branch, location, active);

-- Post-migration validation.
SELECT category_id, branch, location, category, qr_code, active
FROM daily_inspection_category_tbl
ORDER BY branch, location, category;
