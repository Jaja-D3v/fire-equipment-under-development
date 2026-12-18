-- FINAL REVIEW CANDIDATE ONLY: do not execute without explicit approval.
-- This is an alternative to both earlier Monthly Inspection review migrations.
-- MariaDB DDL implicitly commits: apply only statement-by-statement after a
-- verified backup and a successful restore rehearsal.
-- Runtime persistence contract after approval: insert the Monthly header first,
-- insert transactions_tbl with inspection_id = monthly_inspection_tbl.id and
-- transaction_type = 'monthly_inspection', then update header.transaction_id
-- and insert findings/status snapshots in one application transaction.
USE ems_db;

-- PRE-FLIGHT A: Monthly history must be reviewed before adding NOT NULL fields.
SELECT COUNT(*) AS monthly_inspection_headers FROM monthly_inspection_tbl;
SELECT COUNT(*) AS monthly_findings FROM monthly_checklist_findings_tbl;
SELECT COUNT(*) AS monthly_checkpoint_statuses FROM monthly_checkpoint_status_tbl;

-- PRE-FLIGHT B: identify active categories with zero or multiple normalized
-- checklist matches. The approved Emergency Light spelling-only mapping is
-- expected to be the only zero-match result before its explicit update.
SELECT inventory_category.id, inventory_category.category, inventory_category.branch,
       COUNT(checklist_category.id) AS normalized_match_count,
       GROUP_CONCAT(checklist_category.id ORDER BY checklist_category.id) AS checklist_category_ids
FROM monthly_inventory_category_tbl inventory_category
LEFT JOIN monthly_inspection_checklist_category_tbl checklist_category
  ON LOWER(TRIM(checklist_category.category)) = LOWER(TRIM(inventory_category.category))
 AND LOWER(TRIM(checklist_category.branch)) = LOWER(TRIM(inventory_category.branch))
WHERE inventory_category.is_archived = 0
GROUP BY inventory_category.id, inventory_category.category, inventory_category.branch
HAVING COUNT(checklist_category.id) <> 1
ORDER BY inventory_category.branch, inventory_category.category;

-- PRE-FLIGHT C: the Emergency Light override itself must resolve exactly one
-- checklist category for the same branch, or the update below affects no row.
SELECT inventory_category.id, inventory_category.category, inventory_category.branch,
       COUNT(checklist_category.id) AS emergency_light_match_count,
       GROUP_CONCAT(checklist_category.id ORDER BY checklist_category.id) AS checklist_category_ids
FROM monthly_inventory_category_tbl inventory_category
LEFT JOIN monthly_inspection_checklist_category_tbl checklist_category
  ON inventory_category.category = 'Emergency Light Inspection Check sheet'
 AND checklist_category.category = 'Emergency Light Inspection Checksheet'
 AND LOWER(TRIM(checklist_category.branch)) = LOWER(TRIM(inventory_category.branch))
WHERE inventory_category.is_archived = 0
  AND inventory_category.category = 'Emergency Light Inspection Check sheet'
GROUP BY inventory_category.id, inventory_category.category, inventory_category.branch
HAVING COUNT(checklist_category.id) <> 1;

-- 1. Explicit inventory-to-checklist category mapping. Existing referenced IDs
-- are all INT UNSIGNED and all affected tables are InnoDB.
ALTER TABLE monthly_inventory_category_tbl
    ADD COLUMN inspection_category_id INT UNSIGNED NULL AFTER branch,
    ADD KEY idx_monthly_inventory_inspection_category (inspection_category_id),
    ADD CONSTRAINT fk_monthly_inventory_inspection_category
        FOREIGN KEY (inspection_category_id)
        REFERENCES monthly_inspection_checklist_category_tbl (id)
        ON UPDATE CASCADE ON DELETE RESTRICT;

-- Only uniquely resolved normalized category + branch matches are mapped.
UPDATE monthly_inventory_category_tbl inventory_category
INNER JOIN (
    SELECT resolved.inventory_category_id, resolved.checklist_category_id
    FROM (
        SELECT inventory_source.id AS inventory_category_id,
               MIN(checklist_source.id) AS checklist_category_id
        FROM monthly_inventory_category_tbl inventory_source
        INNER JOIN monthly_inspection_checklist_category_tbl checklist_source
          ON LOWER(TRIM(checklist_source.category)) = LOWER(TRIM(inventory_source.category))
         AND LOWER(TRIM(checklist_source.branch)) = LOWER(TRIM(inventory_source.branch))
        WHERE inventory_source.is_archived = 0
        GROUP BY inventory_source.id
        HAVING COUNT(checklist_source.id) = 1
    ) resolved
) mapping ON mapping.inventory_category_id = inventory_category.id
SET inventory_category.inspection_category_id = mapping.checklist_category_id
WHERE inventory_category.is_archived = 0;

-- Approved Emergency Light spelling-only mapping. The derived guard ensures it
-- is applied only when exactly one checklist category exists in that branch.
UPDATE monthly_inventory_category_tbl inventory_category
INNER JOIN (
    SELECT resolved.inventory_category_id, resolved.checklist_category_id
    FROM (
        SELECT inventory_source.id AS inventory_category_id,
               MIN(checklist_source.id) AS checklist_category_id
        FROM monthly_inventory_category_tbl inventory_source
        INNER JOIN monthly_inspection_checklist_category_tbl checklist_source
          ON inventory_source.category = 'Emergency Light Inspection Check sheet'
         AND checklist_source.category = 'Emergency Light Inspection Checksheet'
         AND LOWER(TRIM(checklist_source.branch)) = LOWER(TRIM(inventory_source.branch))
        WHERE inventory_source.is_archived = 0
          AND inventory_source.category = 'Emergency Light Inspection Check sheet'
        GROUP BY inventory_source.id
        HAVING COUNT(checklist_source.id) = 1
    ) resolved
) mapping ON mapping.inventory_category_id = inventory_category.id
SET inventory_category.inspection_category_id = mapping.checklist_category_id
WHERE inventory_category.is_archived = 0;

-- 2. Checkpoint configuration intentionally remains incomplete after migration.
-- NULL values block inspection submission until approved configuration exists.
ALTER TABLE monthly_checklist_checkpoint_tbl
    ADD COLUMN is_critical TINYINT(1) NULL DEFAULT NULL AFTER checkpoint,
    ADD COLUMN is_required TINYINT(1) NULL DEFAULT NULL AFTER is_critical,
    ADD COLUMN is_active TINYINT(1) NULL DEFAULT NULL AFTER is_required,
    ADD COLUMN display_order INT UNSIGNED NULL DEFAULT NULL AFTER is_active,
    ADD CONSTRAINT chk_monthly_checkpoint_is_critical
        CHECK (is_critical IN (0, 1) OR is_critical IS NULL),
    ADD CONSTRAINT chk_monthly_checkpoint_is_required
        CHECK (is_required IN (0, 1) OR is_required IS NULL),
    ADD CONSTRAINT chk_monthly_checkpoint_is_active
        CHECK (is_active IN (0, 1) OR is_active IS NULL);

-- REVIEW ONLY: existing application display order is alphabetical. Do not fill
-- display_order until the business owner approves an intended sequence.
SELECT checklist_category.category, checklist_category.branch,
       checkpoint.id AS checkpoint_id, checkpoint.checkpoint
FROM monthly_inspection_checklist_category_tbl checklist_category
INNER JOIN monthly_checklist_checkpoint_tbl checkpoint
  ON checkpoint.category_id = checklist_category.id
ORDER BY checklist_category.branch, checklist_category.category,
         checkpoint.checkpoint, checkpoint.id;

-- 3. Equipment-level monthly duplicate scope and header-to-transaction link.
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

-- 4. Findings retain stable inventory references and historical labels.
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

-- 5. Snapshot fields become NOT NULL only because runtime submission must reject
-- any checkpoint with NULL criticality, required status, active status, or order.
ALTER TABLE monthly_checkpoint_status_tbl
    ADD COLUMN checkpoint_snapshot VARCHAR(255) NOT NULL AFTER checkpoint_id,
    ADD COLUMN is_critical_snapshot TINYINT(1) NOT NULL AFTER checkpoint_snapshot,
    ADD COLUMN is_required_snapshot TINYINT(1) NOT NULL AFTER is_critical_snapshot,
    ADD COLUMN display_order_snapshot INT UNSIGNED NOT NULL AFTER is_required_snapshot;

-- POST-FLIGHT: no active inventory category intended for scanning may remain
-- unmapped. Investigate every row returned before enabling the scanner path.
SELECT id, category, branch
FROM monthly_inventory_category_tbl
WHERE is_archived = 0 AND inspection_category_id IS NULL
ORDER BY branch, category;
