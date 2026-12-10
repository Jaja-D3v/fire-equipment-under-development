<?php
require_once __DIR__ . '/../config/db.php';

// Return only the newest inspection for each equipment code and branch.
function getInspectionTransactionsSql()
{
    $allInspections = "(
        SELECT t.transaction_id, t.category AS equipment, t.category, 0 AS category_id, 1 AS pending_count, 0 AS location_count, t.branch, t.status,
               i.extinguisher_code AS code, i.location,
               i.date_inspected AS inspection_date, i.inspect_id AS inspection_id, t.submitted_at,
               t.submitted_by,
               CONCAT(t.category, '|', i.extinguisher_code) AS dedupe_key
        FROM transactions_tbl t
        INNER JOIN inspection_checklist_tbl i
            ON i.inspect_id = t.inspection_id
        WHERE t.category = 'Fire Extinguisher'
          AND t.transaction_type = 'inspection'

        UNION ALL

        SELECT t.transaction_id, t.category AS equipment, t.category, 0 AS category_id, 1 AS pending_count, 0 AS location_count, t.branch, t.status,
               i.chemical_spill_kit_code AS code, i.location,
               i.inspection_date AS inspection_date, i.inspection_id AS inspection_id, t.submitted_at,
               t.submitted_by,
               CONCAT(t.category, '|', i.chemical_spill_kit_code) AS dedupe_key
        FROM transactions_tbl t
        INNER JOIN chemical_spill_kit_inspection_tbl i
            ON i.inspection_id = t.inspection_id
        WHERE t.category = 'Chemical Spill Kit'
          AND t.transaction_type = 'inspection'

        UNION ALL

        -- A Daily submission writes one transaction per parameter. Pending Daily
        -- rows are grouped by their logical category name, branch, and inspection date. Location and
        -- equipment code are deliberately not part of this group.

        SELECT MAX(t.transaction_id) AS transaction_id,
               'Daily Inspection' AS equipment,
               MAX(c.category) AS category,
               0 AS category_id,
               COUNT(DISTINCT t.transaction_id) AS pending_count,
               COUNT(DISTINCT COALESCE(NULLIF(r.location, ''), c.location, '')) AS location_count,
               t.branch,
               LOWER(t.status) AS status,
               '' AS code,
               GROUP_CONCAT(DISTINCT COALESCE(NULLIF(r.location, ''), c.location, '')
                            ORDER BY c.category_id
                            SEPARATOR ' · ') AS location,
               DATE(COALESCE(MAX(r.inspection_date), MAX(t.submitted_at))) AS inspection_date,
               MAX(t.inspection_id) AS inspection_id,
               MAX(t.submitted_at) AS submitted_at,
               'Multiple inspectors' AS submitted_by,
               CONCAT(
                   'Daily Inspection|',
                   t.branch, '|',
                   t.category, '|',
                   DATE(COALESCE(MAX(r.inspection_date), MAX(t.submitted_at))), '|',
                   LOWER(t.status)
               ) AS dedupe_key
        FROM transactions_tbl t
        LEFT JOIN daily_inspection_roster_tbl r
            ON r.transaction_id = t.transaction_id
        INNER JOIN daily_parameter_tbl p
            ON p.id = t.parameter_id
        LEFT JOIN daily_inspection_category_tbl c
            ON c.category_id = p.category_id
        WHERE t.transaction_type = 'daily_inspection'
        GROUP BY t.category, t.branch,
                 DATE(COALESCE(r.inspection_date, t.submitted_at)),
                 LOWER(t.status)
    )";

    // Daily groups include their inspection date in the key, so different dates
    // remain visible while legacy equipment still keeps only its newest record.
    return "(
        SELECT candidate_inspection.*
        FROM $allInspections candidate_inspection
        WHERE NOT EXISTS (
            SELECT 1
            FROM $allInspections newer_inspection
            WHERE newer_inspection.dedupe_key = candidate_inspection.dedupe_key
              AND (
                    newer_inspection.inspection_date > candidate_inspection.inspection_date
                    OR (
                        newer_inspection.inspection_date = candidate_inspection.inspection_date
                        AND newer_inspection.inspection_id > candidate_inspection.inspection_id
                    )
                    OR (
                        newer_inspection.inspection_date = candidate_inspection.inspection_date
                        AND newer_inspection.inspection_id = candidate_inspection.inspection_id
                        AND newer_inspection.transaction_id > candidate_inspection.transaction_id
                    )
              )
        )
    ) inspections";
}
// Count every record that matches the selected filters, before pagination is applied.
function getTransactionsInspectionTotal($branch, $allBranches, $search, $equipment, $dateFrom, $dateTo, $status)
{
    global $conn;

    $sql = "SELECT COUNT(*) AS total
            FROM " . getInspectionTransactionsSql() . "
            WHERE (? = 1 OR (? <> '' AND branch = ?))
              AND (? = '' OR equipment = ?)
              AND (? = '' OR LOWER(status) = LOWER(?))
              AND (? = '' OR DATE(inspection_date) >= ?)
              AND (? = '' OR DATE(inspection_date) <= ?)
              AND (? = '' OR code LIKE CONCAT('%', ?, '%')
                           OR category LIKE CONCAT('%', ?, '%')
                           OR location LIKE CONCAT('%', ?, '%'))";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        error_log('Pending inspections count prepare failed: ' . $conn->error);
        return 0;
    }

    $stmt->bind_param(
        'issssssssssssss',
        $allBranches,
        $branch,
        $branch,
        $equipment,
        $equipment,
        $status,
        $status,
        $dateFrom,
        $dateFrom,
        $dateTo,
        $dateTo,
        $search,
        $search,
        $search,
        $search
    );

    if (!$stmt->execute()) {
        error_log('Pending inspections count failed: ' . $stmt->error);
        $stmt->close();
        return 0;
    }

    $stmt->bind_result($total);
    $stmt->fetch();
    $stmt->close();
    return (int) $total;
}

// Fetch one filtered page and apply a fixed allow-listed SQL order for the selected sort key.
function getTransactionsInspectionPage($branch, $allBranches, $search, $equipment, $dateFrom, $dateTo, $status, $limit, $offset, $sort = 'date_desc')
{
    global $conn;

    // SQL identifiers cannot be bound, so map the accepted key to complete trusted clauses.
    $sortOrders = [
        'code_asc' => 'code ASC, inspection_date DESC, transaction_id DESC',
        'code_desc' => 'code DESC, inspection_date DESC, transaction_id DESC',
        'date_asc' => 'inspection_date ASC, transaction_id ASC',
        'date_desc' => 'inspection_date DESC, transaction_id DESC',
    ];
    $orderBy = $sortOrders[$sort] ?? $sortOrders['date_desc'];

    $sql = "SELECT transaction_id, inspection_id, equipment, category, category_id, pending_count, location_count, branch, status, code, location, inspection_date, submitted_at, submitted_by
            FROM " . getInspectionTransactionsSql() . "
            WHERE (? = 1 OR (? <> '' AND branch = ?))
              AND (? = '' OR equipment = ?)
              AND (? = '' OR LOWER(status) = LOWER(?))
              AND (? = '' OR DATE(inspection_date) >= ?)
              AND (? = '' OR DATE(inspection_date) <= ?)
              AND (? = '' OR code LIKE CONCAT('%', ?, '%')
                           OR category LIKE CONCAT('%', ?, '%')
                           OR location LIKE CONCAT('%', ?, '%'))
            ORDER BY $orderBy
            LIMIT ? OFFSET ?";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        error_log('Pending inspections page prepare failed: ' . $conn->error);
        return [];
    }

    $stmt->bind_param(
        'issssssssssssssii',
        $allBranches,
        $branch,
        $branch,
        $equipment,
        $equipment,
        $status,
        $status,
        $dateFrom,
        $dateFrom,
        $dateTo,
        $dateTo,
        $search,
        $search,
        $search,
        $search,
        $limit,
        $offset
    );

    if (!$stmt->execute()) {
        error_log('Pending inspections page query failed: ' . $stmt->error);
        $stmt->close();
        return [];
    }

    $result = $stmt->get_result();
    $records = [];
    while ($row = $result->fetch_assoc()) {
        $records[] = $row;
    }

    $stmt->close();
    return $records;
}

// Count statuses for the same filtered dataset used by the inspections list, before pagination.
function getTransactionsInspectionStatusCounts($branch, $allBranches, $search, $equipment, $dateFrom, $dateTo, $status)
{
    global $conn;

    $sql = "SELECT LOWER(status) AS status_key, COUNT(*) AS total
            FROM " . getInspectionTransactionsSql() . "
            WHERE (? = 1 OR (? <> '' AND branch = ?))
              AND (? = '' OR equipment = ?)
              AND (? = '' OR LOWER(status) = LOWER(?))
              AND (? = '' OR DATE(inspection_date) >= ?)
              AND (? = '' OR DATE(inspection_date) <= ?)
              AND (? = '' OR code LIKE CONCAT('%', ?, '%')
                           OR category LIKE CONCAT('%', ?, '%')
                           OR location LIKE CONCAT('%', ?, '%'))
            GROUP BY LOWER(status)";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        error_log('Pending inspection status count prepare failed: ' . $conn->error);
        return ['pending' => 0, 'approved' => 0, 'rejected' => 0];
    }

    $stmt->bind_param(
        'issssssssssssss',
        $allBranches,
        $branch,
        $branch,
        $equipment,
        $equipment,
        $status,
        $status,
        $dateFrom,
        $dateFrom,
        $dateTo,
        $dateTo,
        $search,
        $search,
        $search,
        $search
    );
    if (!$stmt->execute()) {
        error_log('Pending inspection status count failed: ' . $stmt->error);
        $stmt->close();
        return ['pending' => 0, 'approved' => 0, 'rejected' => 0];
    }

    $counts = ['pending' => 0, 'approved' => 0, 'rejected' => 0];
    $stmt->bind_result($statusKey, $total);
    while ($stmt->fetch()) {
        if (isset($counts[$statusKey])) {
            $counts[$statusKey] = (int) $total;
        }
    }

    $stmt->close();
    return $counts;
}

// Count pending records from the same latest-transaction dataset used by the approvals list.
function getPendingTransactionsInspectionCount($branch, $allBranches)
{
    global $conn;

    $sql = "SELECT COUNT(*) AS total
            FROM " . getInspectionTransactionsSql() . "
            WHERE (? = 1 OR (? <> '' AND branch = ?))
              AND LOWER(status) = 'pending'";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        error_log('Pending transactions inspection count prepare failed: ' . $conn->error);
        return 0;
    }

    $stmt->bind_param('iss', $allBranches, $branch, $branch);
    if (!$stmt->execute()) {
        error_log('Pending transactions inspection count failed: ' . $stmt->error);
        $stmt->close();
        return 0;
    }

    $stmt->bind_result($total);
    $stmt->fetch();
    $stmt->close();
    return (int) $total;
}
