-- Daily Inspection correction audit trail.
-- Apply once; corrections are scoped to one submitted Daily Inspection checklist item.
CREATE TABLE IF NOT EXISTS daily_inspection_corrections_tbl (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    transaction_id INT UNSIGNED NOT NULL,
    parameter_id INT UNSIGNED NOT NULL,
    what_to_check_id INT UNSIGNED NOT NULL,
    corrected_by VARCHAR(50) NOT NULL,
    corrected_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_daily_inspection_correction (transaction_id, what_to_check_id),
    KEY idx_daily_correction_parameter (parameter_id),
    CONSTRAINT fk_daily_correction_transaction
        FOREIGN KEY (transaction_id) REFERENCES transactions_tbl (transaction_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_daily_correction_parameter
        FOREIGN KEY (parameter_id) REFERENCES daily_parameter_tbl (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_daily_correction_checklist
        FOREIGN KEY (what_to_check_id) REFERENCES daily_what_to_check_tbl (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
