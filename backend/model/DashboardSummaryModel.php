<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/dashboard-equipment.php';

// Run a prepared, read-only query using the project's shared mysqli connection.
function dashboardSummarySelect($sql, $parameterTypes = '', array $parameters = [])
{
    global $conn;
    $statement = $conn->prepare($sql);

    try {
        if ($parameterTypes !== '') {
            $statement->bind_param($parameterTypes, ...$parameters);
        }
        $statement->execute();
        $result = $statement->get_result();
        $rows = $result->fetch_all(MYSQLI_ASSOC);
        $result->free();
        return $rows;
    } finally {
        $statement->close();
    }
}

// Get active branch options for the Admin filter.
function getDashboardSummaryBranches()
{
    $rows = dashboardSummarySelect(
        "SELECT value FROM maintenance_dropdown_tbl
         WHERE category = 'branch' AND status = 'active' ORDER BY value"
    );
    return array_column($rows, 'value');
}

// Use extinguisher codes to match inventory units with inspection records.
function getDashboardFireExtinguisherSummary(array $filters)
{
    return dashboardEquipmentSummary(
        'fire_extinguishers_tbl',
        'inspection_checklist_tbl',
        'extinguisher_code',
        'extinguisher_code',
        'date_inspected',
        $filters
    );
}

// Count distinct kits, not individual rows of kit materials.
function getDashboardChemicalSpillKitSummary(array $filters)
{
    return dashboardEquipmentSummary(
        'chemical_spill_kit_materials_inventory_tbl',
        'chemical_spill_kit_inspection_tbl',
        'chemical_spill_kit_id',
        'chemical_spill_kit_id',
        'inspection_date',
        $filters
    );
}

// Daily Inspection is parameter-based, not inventory-table-based. A parameter is
// counted once even though one logical submission writes one transaction per parameter.
function getDashboardDailyInspectionSummary(array $filters)
{
    $prefix = getDashboardDailyInspectionCategoryPrefix();
    if ($prefix === '') throw new RuntimeException('Daily Inspection dashboard category is not configured.');
    $categoryPattern = strtolower(trim($prefix)) . '%';
    $branchSql = $filters['branch'] === 'all' ? '' : ' AND LOWER(TRIM(c.branch)) = LOWER(TRIM(?))';
    $branchParameters = $filters['branch'] === 'all' ? array() : array($filters['branch']);
    $branchTypes = $filters['branch'] === 'all' ? '' : 's';

    $countsSql = "SELECT COUNT(DISTINCT p.id) AS active,
                         COUNT(DISTINCT CASE WHEN t.transaction_id IS NOT NULL THEN p.id END) AS inspected
                  FROM daily_inspection_category_tbl c
                  INNER JOIN daily_parameter_tbl p ON p.category_id=c.category_id AND p.active=1
                  LEFT JOIN daily_inspection_roster_tbl r ON r.parameter_id=p.id
                    AND r.inspection_date>=? AND r.inspection_date<?
                  LEFT JOIN transactions_tbl t ON t.transaction_id=r.transaction_id
                    AND t.transaction_type='daily_inspection'
                  WHERE c.active=1 AND LOWER(TRIM(c.category)) LIKE ?" . $branchSql;
    $countsParameters = array_merge(array($filters['start'], $filters['end'], $categoryPattern), $branchParameters);
    $counts = dashboardSummarySelect($countsSql, 'sss' . $branchTypes, $countsParameters)[0] ?? array();
    $active = (int) ($counts['active'] ?? 0);
    $inspected = min($active, (int) ($counts['inspected'] ?? 0));

    $historyFilters = $filters;
    $logicalSubmissions = dashboardDailyInspectionLogicalSubmissions($historyFilters, $categoryPattern);
    $statusBreakdown = array('total' => 0, 'approved' => 0, 'pending' => 0, 'rejected' => 0, 'mixed' => 0, 'unknown' => 0);
    foreach ($logicalSubmissions as $submission) {
        $status = $submission['status_key'];
        if (!isset($statusBreakdown[$status])) $status = 'unknown';
        $statusBreakdown[$status]++;
        $statusBreakdown['total']++;
    }

    $historyUniqueSql = "SELECT COUNT(DISTINCT p.id) AS total
                         FROM daily_inspection_category_tbl c
                         INNER JOIN daily_parameter_tbl p ON p.category_id=c.category_id AND p.active=1
                         INNER JOIN daily_inspection_roster_tbl r ON r.parameter_id=p.id
                         INNER JOIN transactions_tbl t ON t.transaction_id=r.transaction_id AND t.transaction_type='daily_inspection'
                         WHERE c.active=1 AND LOWER(TRIM(c.category)) LIKE ?
                           AND r.inspection_date>=? AND r.inspection_date<?" . $branchSql;
    $historyParameters = array_merge(array($categoryPattern, $filters['start'], $filters['end']), $branchParameters);
    $history = dashboardSummarySelect($historyUniqueSql, 'sss' . $branchTypes, $historyParameters)[0] ?? array();

    $latestSql = "SELECT MAX(r.inspection_date) AS latest_inspection_date
                  FROM daily_inspection_category_tbl c
                  INNER JOIN daily_parameter_tbl p ON p.category_id=c.category_id AND p.active=1
                  INNER JOIN daily_inspection_roster_tbl r ON r.parameter_id=p.id
                  INNER JOIN transactions_tbl t ON t.transaction_id=r.transaction_id AND t.transaction_type='daily_inspection'
                  WHERE c.active=1 AND LOWER(TRIM(c.category)) LIKE ?" . $branchSql;
    $latest = dashboardSummarySelect($latestSql, 's' . $branchTypes, array_merge(array($categoryPattern), $branchParameters))[0] ?? array();

    return array(
        'active' => $active,
        'inspected' => $inspected,
        'not_inspected' => max(0, $active - $inspected),
        'submissions' => $statusBreakdown['total'],
        'history_unique' => (int) ($history['total'] ?? 0),
        'monthly' => dashboardDailyInspectionMonthlyCounts($filters, $categoryPattern),
        'comparison' => dashboardDailyInspectionMonthlyCounts(array_merge($filters, array('start' => $filters['comparison_start'], 'end' => $filters['comparison_end'])), $categoryPattern),
        'latest_inspection_date' => $latest['latest_inspection_date'] ?? null,
        'status_breakdown' => $statusBreakdown
    );
}

function dashboardDailyInspectionLogicalSubmissions(array $filters, $categoryPattern)
{
    $branchSql = $filters['branch'] === 'all' ? '' : ' AND LOWER(TRIM(c.branch)) = LOWER(TRIM(?))';
    $parameters = array($categoryPattern, $filters['start'], $filters['end']);
    $types = 'sss';
    if ($filters['branch'] !== 'all') {
        $parameters[] = $filters['branch'];
        $types .= 's';
    }
    return dashboardSummarySelect(
        "SELECT t.branch,t.category,t.inspection_id,r.inspection_date,
                COALESCE(NULLIF(r.location,''),c.location,'') AS location,
                CASE WHEN COUNT(DISTINCT LOWER(TRIM(t.status)))=1 THEN MIN(LOWER(TRIM(t.status))) ELSE 'mixed' END AS status_key
         FROM transactions_tbl t
         INNER JOIN daily_inspection_roster_tbl r ON r.transaction_id=t.transaction_id
         INNER JOIN daily_parameter_tbl p ON p.id=t.parameter_id AND p.active=1
         INNER JOIN daily_inspection_category_tbl c ON c.category_id=p.category_id AND c.active=1
         WHERE t.transaction_type='daily_inspection' AND LOWER(TRIM(c.category)) LIKE ?
           AND r.inspection_date>=? AND r.inspection_date<?" . $branchSql . "
         GROUP BY t.branch,t.category,t.inspection_id,r.inspection_date,COALESCE(NULLIF(r.location,''),c.location,'')",
        $types,
        $parameters
    );
}

function dashboardDailyInspectionMonthlyCounts(array $filters, $categoryPattern)
{
    $branchSql = $filters['branch'] === 'all' ? '' : ' AND LOWER(TRIM(c.branch)) = LOWER(TRIM(?))';
    $parameters = array($categoryPattern, $filters['start'], $filters['end']);
    $types = 'sss';
    if ($filters['branch'] !== 'all') {
        $parameters[] = $filters['branch'];
        $types .= 's';
    }
    return dashboardSummarySelect(
        "SELECT DATE_FORMAT(r.inspection_date, '%Y-%m') AS month, COUNT(DISTINCT p.id) AS inspected
         FROM transactions_tbl t
         INNER JOIN daily_inspection_roster_tbl r ON r.transaction_id=t.transaction_id
         INNER JOIN daily_parameter_tbl p ON p.id=t.parameter_id AND p.active=1
         INNER JOIN daily_inspection_category_tbl c ON c.category_id=p.category_id AND c.active=1
         WHERE t.transaction_type='daily_inspection' AND LOWER(TRIM(c.category)) LIKE ?
           AND r.inspection_date>=? AND r.inspection_date<?" . $branchSql . "
         GROUP BY DATE_FORMAT(r.inspection_date, '%Y-%m') ORDER BY month",
        $types,
        $parameters
    );
}

// Table and column names come only from the two model functions above, never requests.
function dashboardEquipmentSummary($inventoryTable, $inspectionTable, $inventoryKey, $inspectionKey, $dateColumn, array $filters)
{
    $branch = $filters['branch'];
    $branchSql = '';
    if ($branch !== 'all') {
        $branchSql = ' AND LOWER(TRIM(k.branch)) = LOWER(TRIM(?))';
    }
    $parameters = [$filters['start'], $filters['end']];
    $parameterTypes = 'ss';
    if ($branch !== 'all') {
        $parameters[] = $branch;
        $parameterTypes .= 's';
    }

    // The outer inventory query uses only branch and archive filters.
    // Dates apply inside EXISTS, so changing dates never changes the active inventory.
    // Any matching inspection qualifies; repeated records count a unit only once.
    $inventoryCounts = dashboardSummarySelect(
        "SELECT COUNT(*) AS active,
                COALESCE(SUM(EXISTS (
                    SELECT 1 FROM $inspectionTable i
                    WHERE i.$inspectionKey = k.equipment_key
                      AND LOWER(TRIM(i.branch)) = LOWER(TRIM(k.branch))
                      AND i.$dateColumn >= ? AND i.$dateColumn < ?
                )), 0) AS inspected
         FROM (
             SELECT DISTINCT k.$inventoryKey AS equipment_key, k.branch
             FROM $inventoryTable k WHERE k.archived = 0 $branchSql
         ) k",
        $parameterTypes,
        $parameters
    )[0];

    $history = dashboardEquipmentHistoryCounts($inspectionTable, $inspectionKey, $dateColumn, $filters);
    $monthly = dashboardEquipmentMonthlyCounts($inspectionTable, $inspectionKey, $dateColumn, $filters);
    // Compare whole calendar months even when a different inspection range is selected.
    $comparisonFilters = $filters;
    $comparisonFilters['start'] = $filters['comparison_start'];
    $comparisonFilters['end'] = $filters['comparison_end'];
    $comparison = dashboardEquipmentMonthlyCounts($inspectionTable, $inspectionKey, $dateColumn, $comparisonFilters);

    return array(
        'active' => (int) $inventoryCounts['active'],
        'inspected' => (int) $inventoryCounts['inspected'],
        'not_inspected' => (int) $inventoryCounts['active'] - (int) $inventoryCounts['inspected'],
        'submissions' => (int) $history['submissions'],
        'history_unique' => (int) $history['unique_equipment'],
        'monthly' => $monthly,
        'comparison' => $comparison
    );
}

// History includes archived units and every inspection submission in the range.
function dashboardEquipmentHistoryCounts($table, $key, $dateColumn, array $filters)
{
    $parameters = [$filters['start'], $filters['end']];
    $branchSql = '';
    $parameterTypes = 'ss';
    if ($filters['branch'] !== 'all') {
        $branchSql = ' AND LOWER(TRIM(i.branch)) = LOWER(TRIM(?))';
        $parameters[] = $filters['branch'];
        $parameterTypes .= 's';
    }
    // This counts header records and distinct identities, never CSK material rows.
    return dashboardSummarySelect(
        "SELECT COUNT(*) AS submissions,
                COUNT(DISTINCT i.$key, i.branch) AS unique_equipment
         FROM $table i WHERE i.$dateColumn >= ? AND i.$dateColumn < ? $branchSql",
        $parameterTypes,
        $parameters
    )[0];
}

// Count a unit once per month. A unit may appear in more than one month.
function dashboardEquipmentMonthlyCounts($table, $key, $dateColumn, array $filters)
{
    $parameters = [$filters['start'], $filters['end']];
    $branchSql = '';
    $parameterTypes = 'ss';
    if ($filters['branch'] !== 'all') {
        $branchSql = ' AND LOWER(TRIM(i.branch)) = LOWER(TRIM(?))';
        $parameters[] = $filters['branch'];
        $parameterTypes .= 's';
    }
    return dashboardSummarySelect(
        "SELECT DATE_FORMAT(i.$dateColumn, '%Y-%m') AS month,
                COUNT(DISTINCT i.$key, i.branch) AS inspected
         FROM $table i WHERE i.$dateColumn >= ? AND i.$dateColumn < ? $branchSql
         GROUP BY DATE_FORMAT(i.$dateColumn, '%Y-%m') ORDER BY month",
        $parameterTypes,
        $parameters
    );
}

// Count submitted inspection headers by equipment category and available review status.
function getDashboardSubmissionBreakdown(array $filters)
{
    $fireBranch = $filters['branch'] === 'all' ? '' : ' AND LOWER(TRIM(i.branch)) = LOWER(TRIM(?))';
    $kitBranch = $filters['branch'] === 'all' ? '' : ' AND LOWER(TRIM(i.branch)) = LOWER(TRIM(?))';
    $types = 'ssss';
    $parameters = [$filters['start'], $filters['end'], $filters['start'], $filters['end']];
    if ($filters['branch'] !== 'all') {
        $types = 'ssssss';
        $parameters = [$filters['start'], $filters['end'], $filters['branch'], $filters['start'], $filters['end'], $filters['branch']];
    }

    $rows = dashboardSummarySelect(
        "SELECT equipment_type, status_key, COUNT(*) AS total
         FROM (
             SELECT 'fire_extinguisher' AS equipment_type,
                    CASE i.evaluation_status
                        WHEN 'Pending' THEN 'pending'
                        WHEN 'Approved' THEN 'approved'
                        WHEN 'Rejected' THEN 'rejected'
                        ELSE 'unknown'
                    END AS status_key
             FROM inspection_checklist_tbl i
             WHERE i.date_inspected >= ? AND i.date_inspected < ? $fireBranch

             UNION ALL

             SELECT 'chemical_spill_kit' AS equipment_type,
                    CASE LOWER(TRIM(COALESCE(t.status, '')))
                        WHEN 'pending' THEN 'pending'
                        WHEN 'approved' THEN 'approved'
                        WHEN 'rejected' THEN 'rejected'
                        ELSE 'unknown'
                    END AS status_key
             FROM chemical_spill_kit_inspection_tbl i
             LEFT JOIN transactions_tbl t
               ON t.inspection_id = i.inspection_id
              AND t.branch = i.branch
              AND t.category = 'Chemical Spill Kit'
              AND t.transaction_type = 'inspection'
             WHERE i.inspection_date >= ? AND i.inspection_date < ? $kitBranch
         ) submissions
         GROUP BY equipment_type, status_key",
        $types,
        $parameters
    );

    $breakdown = [
        'fire_extinguisher' => ['total' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0, 'unknown' => 0],
        'chemical_spill_kit' => ['total' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0, 'unknown' => 0],
        'daily_inspection' => ['total' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0, 'mixed' => 0, 'unknown' => 0]
    ];
    foreach ($rows as $row) {
        $type = $row['equipment_type'];
        $status = $row['status_key'];
        if (!isset($breakdown[$type], $breakdown[$type][$status])) continue;
        $count = (int) $row['total'];
        $breakdown[$type][$status] += $count;
        $breakdown[$type]['total'] += $count;
    }

    // Daily status is calculated once per full location-based submission, never per parameter transaction.
    $dailySummary = getDashboardDailyInspectionSummary($filters);
    $breakdown['daily_inspection'] = $dailySummary['status_breakdown'];

    return $breakdown;
}
