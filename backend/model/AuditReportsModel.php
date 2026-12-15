<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/InspectionModel.php';

function auditReportOptions()
{
    global $conn;
    // Collect branches from shared configuration and current active inventory.
    $branchResult = mysqli_query(
        $conn,
        "SELECT TRIM(value) AS value FROM maintenance_dropdown_tbl
        WHERE category = 'branch' AND status = 'active' AND TRIM(value) <> ''
        UNION SELECT TRIM(branch) AS value FROM fire_extinguishers_tbl
        WHERE archived = 0 AND TRIM(branch) <> ''
        UNION SELECT TRIM(branch) AS value FROM chemical_spill_kit_materials_inventory_tbl
        WHERE archived = 0 AND TRIM(branch) <> ''
        UNION SELECT TRIM(branch) AS value FROM daily_inspection_category_tbl
        WHERE active = 1 AND TRIM(branch) <> '' ORDER BY value"
    );
    if (!$branchResult) {
        throw new RuntimeException('Could not load annual report branches: ' . mysqli_error($conn));
    }
    $branches = mysqli_fetch_all($branchResult, MYSQLI_ASSOC);
    mysqli_free_result($branchResult);
    $rangeResult = mysqli_query(
        $conn,
        "SELECT MIN(report_year) AS first_year FROM (
            SELECT YEAR(date_inspected) AS report_year
            FROM inspection_checklist_tbl
            WHERE date_inspected >= '1900-01-01'
            UNION ALL
            SELECT YEAR(inspection_date) AS report_year
            FROM chemical_spill_kit_inspection_tbl
            WHERE inspection_date >= '1900-01-01'
            UNION ALL
            SELECT YEAR(COALESCE(r.inspection_date, t.submitted_at)) AS report_year
            FROM transactions_tbl t
            LEFT JOIN daily_inspection_roster_tbl r ON r.transaction_id = t.transaction_id
            WHERE t.transaction_type = 'daily_inspection'
              AND COALESCE(r.inspection_date, DATE(t.submitted_at)) >= '1900-01-01'
            UNION ALL
            SELECT YEAR(no_work_date) AS report_year
            FROM daily_inspection_no_work_dates
            WHERE no_work_date >= '1900-01-01'
        ) report_years"
    );
    if (!$rangeResult) {
        throw new RuntimeException('Could not load annual report years: ' . mysqli_error($conn));
    }
    $range = mysqli_fetch_assoc($rangeResult);
    mysqli_free_result($rangeResult);
    $current = (int) date('Y');
    $first = min($current, max(1900, (int) ($range['first_year'] ?: $current)));
    return [
        'equipment' => [
            ['value' => 'fire-extinguisher', 'label' => 'Fire Extinguisher', 'available' => true],
            ['value' => 'chemical-spill-kit', 'label' => 'Chemical Spill Kit', 'available' => true],
            ['value' => 'daily-inspection', 'label' => 'Daily Inspection', 'available' => true]
        ],
        'daily_categories' => auditDailyInspectionCategories(),
        'branches' => array_column($branches, 'value'),
        'years' => range($current, $first),
        'current_year' => $current
    ];
}

function auditDailyInspectionCategories()
{
    global $conn;
    $result = mysqli_query($conn, "SELECT category, branch
        FROM daily_inspection_category_tbl
        WHERE active = 1 AND TRIM(category) <> '' AND TRIM(branch) <> ''
        GROUP BY category, branch
        ORDER BY branch, category");
    if (!$result) throw new RuntimeException('Could not load Daily Inspection categories: ' . mysqli_error($conn));
    $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
    mysqli_free_result($result);
    return $rows;
}

function auditGetDailyInspectionAnnualReport($year, $branch, $category)
{
    global $conn;
    $parametersSql = "SELECT c.category_id, c.category, c.branch, c.location,
            p.id AS parameter_id, p.parameter
        FROM daily_inspection_category_tbl c
        INNER JOIN daily_parameter_tbl p ON p.category_id = c.category_id AND p.active = 1
        WHERE c.active = 1 AND c.category = ? AND c.branch = ?
        ORDER BY c.location, p.id";
    $stmt = mysqli_prepare($conn, $parametersSql);
    mysqli_stmt_bind_param($stmt, 'ss', $category, $branch);
    mysqli_stmt_execute($stmt);
    $rows = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);

    $start = sprintf('%04d-01-01', $year);
    $end = sprintf('%04d-01-01', $year + 1);
    $statusSql = "SELECT t.parameter_id, DATE(COALESCE(r.inspection_date, t.submitted_at)) AS inspection_date,
            CASE
                WHEN SUM(CASE WHEN LOWER(t.status) = 'approved' THEN 1 ELSE 0 END) > 0 THEN 'approved'
                WHEN SUM(CASE WHEN LOWER(t.status) = 'pending' THEN 1 ELSE 0 END) > 0 THEN 'pending'
            END AS indicator
        FROM transactions_tbl t
        LEFT JOIN daily_inspection_roster_tbl r ON r.transaction_id = t.transaction_id
        WHERE t.transaction_type = 'daily_inspection' AND LOWER(t.status) IN ('approved', 'pending')
          AND t.category = ? AND t.branch = ?
          AND DATE(COALESCE(r.inspection_date, t.submitted_at)) >= ?
          AND DATE(COALESCE(r.inspection_date, t.submitted_at)) < ?
        GROUP BY t.parameter_id, DATE(COALESCE(r.inspection_date, t.submitted_at))";
    $stmt = mysqli_prepare($conn, $statusSql);
    mysqli_stmt_bind_param($stmt, 'ssss', $category, $branch, $start, $end);
    mysqli_stmt_execute($stmt);
    $inspectionStatuses = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);

    $nwSql = "SELECT DISTINCT n.no_work_date
        FROM daily_inspection_no_work_dates n
        INNER JOIN daily_inspection_category_tbl c ON c.category_id = n.category_id
        WHERE c.active = 1 AND c.category = ? AND n.branch = ?
          AND n.no_work_date >= ? AND n.no_work_date < ?";
    $stmt = mysqli_prepare($conn, $nwSql);
    mysqli_stmt_bind_param($stmt, 'ssss', $category, $branch, $start, $end);
    mysqli_stmt_execute($stmt);
    $noWork = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);

    $statusByParameter = [];
    $approvedCount = 0;
    foreach ($inspectionStatuses as $item) {
        $statusByParameter[(int) $item['parameter_id']][$item['inspection_date']] = $item['indicator'];
        if ($item['indicator'] === 'approved') $approvedCount++;
    }
    $noWorkDates = array_fill_keys(array_column($noWork, 'no_work_date'), true);
    foreach ($rows as &$row) {
        $row['indicators'] = $statusByParameter[(int) $row['parameter_id']] ?? [];
    }
    unset($row);
    return [
        'rows' => $rows,
        'category' => $category,
        'branch' => $branch,
        'no_work_dates' => $noWorkDates,
        'total_equipment' => count($rows),
        'completed' => $approvedCount,
        'missing' => 0,
        'monthly_summary' => []
    ];
}

function auditBuildMonthlyRows($equipment, $inspections)
{
    $completed = [];
    foreach ($inspections as $inspection) {
        if (
            $inspection['evaluation_status'] !== 'Approved'
            || trim((string) $inspection['verified_and_approved_by']) === ''
            || inspectionApprovalValidationErrors($inspection)
        ) continue;
        $month = (int) date('n', strtotime($inspection['date_inspected']));
        $completed[(int) $inspection['equipment_id']][$month] = true;
    }
    $total = 0;
    $monthlyInspected = array_fill(0, 12, 0);
    foreach ($equipment as &$item) {
        $item['months'] = [];
        for ($month = 1; $month <= 12; $month++) {
            $done = !empty($completed[(int) $item['equipment_id']][$month]);
            $item['months'][] = $done;
            if ($done) {
                $total++;
                $monthlyInspected[$month - 1]++;
            }
        }
    }
    unset($item);
    $monthNames = [
        'January',
        'February',
        'March',
        'April',
        'May',
        'June',
        'July',
        'August',
        'September',
        'October',
        'November',
        'December'
    ];
    $monthlySummary = [];
    foreach ($monthNames as $index => $monthName) {
        $monthlySummary[] = [
            'month' => $monthName,
            'inspected' => $monthlyInspected[$index],
            'not_inspected' => count($equipment) - $monthlyInspected[$index]
        ];
    }
    return [
        'rows' => $equipment,
        'total_equipment' => count($equipment),
        'completed' => $total,
        'missing' => count($equipment) * 12 - $total,
        'monthly_summary' => $monthlySummary
    ];
}

function auditGetAnnualReport($year, $branch)
{
    global $conn;
    $all = $branch === '__all__' ? 1 : 0;
    $stmt = mysqli_prepare($conn, "SELECT extinguisher_id AS equipment_id,
        extinguisher_code AS equipment_code, location, TRIM(branch) AS branch
        FROM fire_extinguishers_tbl WHERE archived = 0
        AND (? = 1 OR LOWER(TRIM(branch)) = LOWER(TRIM(?)))
        ORDER BY LOWER(TRIM(branch)), extinguisher_code, extinguisher_id");
    mysqli_stmt_bind_param($stmt, 'is', $all, $branch);
    mysqli_stmt_execute($stmt);
    $equipment = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);

    // Approval identifies inventory by code + branch. Refuse ambiguous mappings.
    $keys = [];
    foreach ($equipment as $item) {
        $key = mb_strtolower(trim($item['branch']) . '\0' . trim($item['equipment_code']), 'UTF-8');
        if (isset($keys[$key])) throw new RuntimeException('Duplicate equipment code within a branch. Resolve inventory ambiguity before reporting.');
        $keys[$key] = true;
    }
    $start = sprintf('%04d-01-01 00:00:00', $year);
    $end = sprintf('%04d-01-01 00:00:00', $year + 1);
    $stmt = mysqli_prepare($conn, "SELECT e.extinguisher_id AS equipment_id, i.*
        FROM inspection_checklist_tbl i
        INNER JOIN fire_extinguishers_tbl e ON e.extinguisher_code = i.extinguisher_code
            AND LOWER(TRIM(e.branch)) = LOWER(TRIM(i.branch))
        WHERE e.archived = 0 AND (? = 1 OR LOWER(TRIM(e.branch)) = LOWER(TRIM(?)))
            AND i.date_inspected >= ? AND i.date_inspected < ?
            AND i.evaluation_status = 'Approved'");
    mysqli_stmt_bind_param($stmt, 'isss', $all, $branch, $start, $end);
    mysqli_stmt_execute($stmt);
    $inspections = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    return auditBuildMonthlyRows($equipment, $inspections);
}

function auditBuildChemicalSpillKitMonthlyRows($equipment, $inspections)
{
    $completed = [];
    foreach ($inspections as $inspection) {
        $month = (int) date('n', strtotime($inspection['inspection_date']));
        $completed[(int) $inspection['equipment_id']][$month] = true;
    }

    $total = 0;
    $monthlyInspected = array_fill(0, 12, 0);
    foreach ($equipment as &$item) {
        $item['months'] = [];
        for ($month = 1; $month <= 12; $month++) {
            $done = !empty($completed[(int) $item['equipment_id']][$month]);
            $item['months'][] = $done;
            if ($done) {
                $total++;
                $monthlyInspected[$month - 1]++;
            }
        }
    }
    unset($item);

    $monthNames = [
        'January',
        'February',
        'March',
        'April',
        'May',
        'June',
        'July',
        'August',
        'September',
        'October',
        'November',
        'December'
    ];
    $monthlySummary = [];
    foreach ($monthNames as $index => $monthName) {
        $monthlySummary[] = [
            'month' => $monthName,
            'inspected' => $monthlyInspected[$index],
            'not_inspected' => count($equipment) - $monthlyInspected[$index]
        ];
    }

    return [
        'rows' => $equipment,
        'total_equipment' => count($equipment),
        'completed' => $total,
        'missing' => count($equipment) * 12 - $total,
        'monthly_summary' => $monthlySummary
    ];
}

function auditGetChemicalSpillKitAnnualReport($year, $branch)
{
    global $conn;
    $all = $branch === '__all__' ? 1 : 0;
    $equipmentSql = "SELECT chemical_spill_kit_id AS equipment_id,
            chemical_spill_kit_code AS equipment_code, location, TRIM(branch) AS branch
        FROM chemical_spill_kit_materials_inventory_tbl
        WHERE archived = 0
          AND (? = 1 OR LOWER(TRIM(branch)) = LOWER(TRIM(?)))
        ORDER BY LOWER(TRIM(branch)), chemical_spill_kit_code, chemical_spill_kit_id";
    $stmt = mysqli_prepare($conn, $equipmentSql);
    if (!$stmt) {
        throw new RuntimeException('Could not prepare Chemical Spill Kit inventory lookup.');
    }
    mysqli_stmt_bind_param($stmt, 'is', $all, $branch);
    if (!mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException('Could not load Chemical Spill Kit inventory: ' . $error);
    }
    $result = mysqli_stmt_get_result($stmt);
    if (!$result) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException('Could not read Chemical Spill Kit inventory: ' . $error);
    }
    $equipment = mysqli_fetch_all($result, MYSQLI_ASSOC);
    mysqli_free_result($result);
    mysqli_stmt_close($stmt);

    $start = sprintf('%04d-01-01 00:00:00', $year);
    $end = sprintf('%04d-01-01 00:00:00', $year + 1);
    $inspectionSql = "SELECT i.chemical_spill_kit_id AS equipment_id, i.inspection_date
        FROM chemical_spill_kit_inspection_tbl i
        INNER JOIN chemical_spill_kit_materials_inventory_tbl k
            ON k.chemical_spill_kit_id = i.chemical_spill_kit_id
            AND LOWER(TRIM(k.branch)) = LOWER(TRIM(i.branch))
        INNER JOIN transactions_tbl t
            ON t.inspection_id = i.inspection_id
            AND t.category = 'Chemical Spill Kit'
            AND t.transaction_type = 'inspection'
            AND LOWER(TRIM(t.branch)) = LOWER(TRIM(i.branch))
        WHERE k.archived = 0
          AND (? = 1 OR LOWER(TRIM(k.branch)) = LOWER(TRIM(?)))
          AND i.inspection_date >= ? AND i.inspection_date < ?
          AND LOWER(TRIM(t.status)) = 'approved'
        ORDER BY i.inspection_date, i.inspection_id";
    $stmt = mysqli_prepare($conn, $inspectionSql);
    if (!$stmt) {
        throw new RuntimeException('Could not prepare Chemical Spill Kit inspection lookup.');
    }
    mysqli_stmt_bind_param($stmt, 'isss', $all, $branch, $start, $end);
    if (!mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException('Could not load approved Chemical Spill Kit inspections: ' . $error);
    }
    $result = mysqli_stmt_get_result($stmt);
    if (!$result) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException('Could not read approved Chemical Spill Kit inspections: ' . $error);
    }
    $inspections = mysqli_fetch_all($result, MYSQLI_ASSOC);
    mysqli_free_result($result);
    mysqli_stmt_close($stmt);

    return auditBuildChemicalSpillKitMonthlyRows($equipment, $inspections);
}
