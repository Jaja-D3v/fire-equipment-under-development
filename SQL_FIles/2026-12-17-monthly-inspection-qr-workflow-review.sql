-- REVIEW ONLY: Monthly Inspection QR workflow schema.
-- Do not execute until the migration and checkpoint classifications are approved.
-- Verified precondition on 2026-12-17: the Monthly inspection header, findings,
-- and checkpoint status tables contain no rows.
USE ems_db;

-- 1. Map each Monthly Inventory category to its independently managed
-- Monthly Inspection checklist category. NULL remains valid for a future
-- inventory category until an administrator maps it deliberately.
ALTER TABLE monthly_inventory_category_tbl
    ADD COLUMN inspection_category_id INT UNSIGNED NULL AFTER branch,
    ADD KEY idx_monthly_inventory_inspection_category (inspection_category_id),
    ADD CONSTRAINT fk_monthly_inventory_inspection_category
        FOREIGN KEY (inspection_category_id)
        REFERENCES monthly_inspection_checklist_category_tbl (id)
        ON UPDATE CASCADE ON DELETE RESTRICT;

-- Map exact category + branch matches first.
UPDATE monthly_inventory_category_tbl inventory_category
INNER JOIN monthly_inspection_checklist_category_tbl checklist_category
    ON LOWER(TRIM(checklist_category.category)) = LOWER(TRIM(inventory_category.category))
   AND LOWER(TRIM(checklist_category.branch)) = LOWER(TRIM(inventory_category.branch))
SET inventory_category.inspection_category_id = checklist_category.id
WHERE inventory_category.is_archived = 0;

-- Approved explicit spelling-only mapping. Neither existing category name changes.
UPDATE monthly_inventory_category_tbl inventory_category
INNER JOIN monthly_inspection_checklist_category_tbl checklist_category
    ON inventory_category.category = 'Emergency Light Inspection Check sheet'
   AND checklist_category.category = 'Emergency Light Inspection Checksheet'
   AND LOWER(TRIM(checklist_category.branch)) = LOWER(TRIM(inventory_category.branch))
SET inventory_category.inspection_category_id = checklist_category.id
WHERE inventory_category.is_archived = 0;

-- 2. Keep new checkpoint configuration explicit. is_critical remains NULL
-- until business owners classify every checkpoint; submission must reject NULL.
ALTER TABLE monthly_checklist_checkpoint_tbl
    ADD COLUMN is_critical TINYINT(1) NULL DEFAULT NULL AFTER checkpoint,
    ADD COLUMN is_required TINYINT(1) NOT NULL DEFAULT 1 AFTER is_critical,
    ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER is_required,
    ADD COLUMN display_order INT UNSIGNED NOT NULL DEFAULT 0 AFTER is_active;

-- Existing rows receive a stable initial order without inferring criticality.
UPDATE monthly_checklist_checkpoint_tbl
SET display_order = id
WHERE display_order = 0;

-- 3. One header is one equipment inspection for one mapped checklist in one month.
-- inspection_month stores the first day of the relevant calendar month.
ALTER TABLE monthly_inspection_tbl
    ADD COLUMN inventory_item_id INT UNSIGNED NOT NULL AFTER category_id,
    ADD COLUMN inspection_month DATE NOT NULL AFTER inspection_date,
    ADD COLUMN inspector VARCHAR(255) NOT NULL AFTER branch,
    ADD COLUMN checklist_category_snapshot VARCHAR(255) NOT NULL AFTER inspector,
    ADD COLUMN transaction_id INT UNSIGNED NULL AFTER checklist_category_snapshot,
    ADD KEY idx_monthly_inspection_inventory_item (inventory_item_id),
    ADD UNIQUE KEY uq_monthly_inspection_equipment_month
        (inventory_item_id, category_id, branch, inspection_month),
    ADD UNIQUE KEY uq_monthly_inspection_transaction (transaction_id),
    ADD CONSTRAINT fk_monthly_inspection_inventory_item
        FOREIGN KEY (inventory_item_id) REFERENCES monthly_inventory_tbl (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    ADD CONSTRAINT fk_monthly_inspection_transaction
        FOREIGN KEY (transaction_id) REFERENCES transactions_tbl (transaction_id)
        ON UPDATE CASCADE ON DELETE RESTRICT;

-- 4. Preserve the selected Monthly Inventory item/category and immutable labels
-- alongside the existing code and location snapshots in each finding.
ALTER TABLE monthly_checklist_findings_tbl
    ADD COLUMN inventory_item_id INT UNSIGNED NOT NULL AFTER inspection_id,
    ADD COLUMN inventory_category_id INT UNSIGNED NOT NULL AFTER inventory_item_id,
    ADD COLUMN inventory_category_snapshot VARCHAR(255) NOT NULL AFTER location,
    ADD KEY idx_monthly_findings_inventory_item (inventory_item_id),
    ADD KEY idx_monthly_findings_inventory_category (inventory_category_id),
    ADD CONSTRAINT fk_monthly_findings_inventory_item
        FOREIGN KEY (inventory_item_id) REFERENCES monthly_inventory_tbl (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    ADD CONSTRAINT fk_monthly_findings_inventory_category
        FOREIGN KEY (inventory_category_id) REFERENCES monthly_inventory_category_tbl (id)
        ON UPDATE CASCADE ON DELETE RESTRICT;

-- 5. Preserve each checkpoint definition as it existed at submission time.
ALTER TABLE monthly_checkpoint_status_tbl
    ADD COLUMN checkpoint_snapshot VARCHAR(255) NOT NULL AFTER checkpoint_id,
    ADD COLUMN is_critical_snapshot TINYINT(1) NOT NULL AFTER checkpoint_snapshot,
    ADD COLUMN is_required_snapshot TINYINT(1) NOT NULL AFTER is_critical_snapshot,
    ADD COLUMN display_order_snapshot INT UNSIGNED NOT NULL AFTER is_required_snapshot;

-- Review after execution: every active Monthly Inventory category intended for
-- scanning must have a non-NULL inspection_category_id before scanner use.
SELECT id, category, branch, inspection_category_id
FROM monthly_inventory_category_tbl
WHERE is_archived = 0
ORDER BY branch, category;
