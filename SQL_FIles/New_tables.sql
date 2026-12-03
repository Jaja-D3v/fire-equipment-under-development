
-- =====================================================
-- KP SAFEHUB - DAILY INSPECTION DATABASE
-- MariaDB 10.4.32
-- Core tables
-- =====================================================

-- 1. PARAMETER MASTER
CREATE TABLE daily_parameter_tbl (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    parameter VARCHAR(150) NOT NULL,
    category VARCHAR(100) NOT NULL,
    branch VARCHAR(100) NOT NULL,
    location VARCHAR(255) DEFAULT NULL,
    added_by VARCHAR(50) DEFAULT NULL,
    added_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    INDEX idx_parameter_branch_category (branch, category)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_general_ci;


-- 2. CHECKLIST DEFINITION
CREATE TABLE daily_what_to_check_tbl (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    parameter_id INT UNSIGNED NOT NULL,
    what_to_check VARCHAR(255) NOT NULL,
    how_to_check TEXT DEFAULT NULL,
    added_by VARCHAR(50) DEFAULT NULL,
    added_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),

    -- Supports the composite relationship from results
    UNIQUE KEY uq_check_item_parameter (id, parameter_id),

    INDEX idx_check_parameter (parameter_id),

    CONSTRAINT fk_check_parameter
        FOREIGN KEY (parameter_id)
        REFERENCES daily_parameter_tbl(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_general_ci;


-- 3. DAILY INSPECTION ROSTER
CREATE TABLE daily_inspection_roster_tbl (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    branch VARCHAR(100) NOT NULL,
    category VARCHAR(100) NOT NULL,
    inspection_date DATE NOT NULL,
    parameter_id INT UNSIGNED NOT NULL,

    -- Historical snapshots
    parameter_name VARCHAR(150) NOT NULL,
    location VARCHAR(255) DEFAULT NULL,
    display_order INT NOT NULL DEFAULT 0,

    -- NULL means Missing
    transaction_id INT UNSIGNED DEFAULT NULL,

    added_by VARCHAR(50) DEFAULT NULL,
    added_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),

    UNIQUE KEY uq_roster_parameter (
        branch,
        category,
        inspection_date,
        parameter_id
    ),

    UNIQUE KEY uq_roster_transaction (transaction_id),

    INDEX idx_roster_inspection (
        branch,
        category,
        inspection_date
    ),

    CONSTRAINT fk_roster_parameter
        FOREIGN KEY (parameter_id)
        REFERENCES daily_parameter_tbl(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_roster_transaction
        FOREIGN KEY (transaction_id)
        REFERENCES transactions_tbl(transaction_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT

) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_general_ci;


-- 4. ACTUAL CHECKLIST RESULTS
CREATE TABLE daily_inspections_what_to_check_tbl (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    parameter_id INT UNSIGNED NOT NULL,
    transaction_id INT UNSIGNED NOT NULL,
    what_to_check_id INT UNSIGNED NOT NULL,
    status VARCHAR(30) NOT NULL,

    added_by VARCHAR(50) DEFAULT NULL,
    added_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),

    UNIQUE KEY uq_transaction_check (
        transaction_id,
        what_to_check_id
    ),

    INDEX idx_result_parameter (parameter_id),

    CONSTRAINT fk_result_parameter
        FOREIGN KEY (parameter_id)
        REFERENCES daily_parameter_tbl(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_result_transaction
        FOREIGN KEY (transaction_id)
        REFERENCES transactions_tbl(transaction_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    -- Ensures the checklist item belongs to the same parameter
    CONSTRAINT fk_result_check_item
        FOREIGN KEY (what_to_check_id, parameter_id)
        REFERENCES daily_what_to_check_tbl(id, parameter_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT

) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_general_ci;
