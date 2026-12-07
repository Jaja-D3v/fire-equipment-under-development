-- Required by category-based Daily Inspection maintenance so parameters can
-- be activated/deactivated independently of their category.
USE ems_db;

ALTER TABLE daily_parameter_tbl
    ADD COLUMN active TINYINT(1) UNSIGNED NOT NULL DEFAULT 1 AFTER category_id,
    ADD KEY idx_daily_parameter_category_active (category_id, active);
