<?php
require_once __DIR__ . '/../config/db.php';

function getExtinguisher($branch = 'all')
{
    global $conn;

    $sql = "
        SELECT
            extinguisher_id,
            extinguisher_code,
            type,
            location,
            branch
        FROM fire_extinguishers_tbl
        WHERE archived = 0
    ";

    if ($branch !== 'all') {

        $sql .= " AND LOWER(TRIM(branch)) = LOWER(TRIM(?)) ";
    }

    $sql .= " ORDER BY extinguisher_code ASC";
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        return false;
    }

    if ($branch !== 'all') {
        $stmt->bind_param("s", $branch);
    }

    $stmt->execute();
    return $stmt->get_result();
}

function getBranches()
{
    global $conn;

    $sql = "
        SELECT DISTINCT branch
        FROM fire_extinguishers_tbl
        WHERE archived = 0
          AND branch IS NOT NULL
          AND TRIM(branch) != ''
        ORDER BY branch ASC
    ";

    return $conn->query($sql);
}

function getFireExtinguisherQRBranches()
{
    global $conn;
    $sql = "SELECT DISTINCT branch FROM fire_extinguishers_tbl WHERE archived = 0 AND branch IS NOT NULL AND TRIM(branch) <> '' ORDER BY branch ASC";
    return $conn->query($sql);
}

function getChemicalSpillKitQRBranches()
{
    global $conn;
    $sql = "SELECT DISTINCT branch FROM chemical_spill_kit_materials_inventory_tbl WHERE archived = 0 AND branch IS NOT NULL AND TRIM(branch) <> '' ORDER BY branch ASC";
    return $conn->query($sql);
}

function getFireExtinguisherQRRows($branch = 'all')
{
    global $conn;
    $sql = "SELECT extinguisher_code AS code, branch, location, type AS equipment_type FROM fire_extinguishers_tbl WHERE archived = 0";
    if ($branch !== 'all') $sql .= " AND LOWER(TRIM(branch)) = LOWER(TRIM(?))";
    $sql .= " ORDER BY extinguisher_code ASC";
    $stmt = $conn->prepare($sql);
    if (!$stmt) return false;
    if ($branch !== 'all') $stmt->bind_param('s', $branch);
    $stmt->execute();
    return $stmt->get_result();
}

function getChemicalSpillKitQRRows($branch = 'all')
{
    global $conn;
    $sql = "SELECT chemical_spill_kit_code AS code, branch, location FROM chemical_spill_kit_materials_inventory_tbl WHERE archived = 0";
    if ($branch !== 'all') {
        $sql .= " AND LOWER(TRIM(branch)) = LOWER(TRIM(?))";
    }
    $sql .= " ORDER BY chemical_spill_kit_code ASC";
    $stmt = $conn->prepare($sql);
    if (!$stmt) return false;
    if ($branch !== 'all') $stmt->bind_param('s', $branch);
    $stmt->execute();
    return $stmt->get_result();
}

function getFireExtinguisherQRRecord($code, $branch)
{
    global $conn;
    $sql = "SELECT extinguisher_code AS code, branch, location, type AS equipment_type FROM fire_extinguishers_tbl WHERE extinguisher_code = ? AND LOWER(TRIM(branch)) = LOWER(TRIM(?)) AND archived = 0 LIMIT 2";
    return getUniqueQRRecord($sql, $code, $branch);
}

function getChemicalSpillKitQRRecord($code, $branch)
{
    global $conn;
    $sql = "SELECT chemical_spill_kit_code AS code, branch, location FROM chemical_spill_kit_materials_inventory_tbl WHERE chemical_spill_kit_code = ? AND LOWER(TRIM(branch)) = LOWER(TRIM(?)) AND archived = 0 LIMIT 2";
    return getUniqueQRRecord($sql, $code, $branch);
}

function getDailyInspectionQRBranches()
{
    global $conn;
    return $conn->query("SELECT DISTINCT branch FROM daily_inspection_category_tbl WHERE qr_code IS NOT NULL AND TRIM(qr_code)<>'' AND active=1 ORDER BY branch");
}

function getDailyInspectionQRRows($branch = 'all')
{
    global $conn;
    $sql = "SELECT qr_code AS code, branch, location, GROUP_CONCAT(category ORDER BY category SEPARATOR ', ') AS equipment_type FROM daily_inspection_category_tbl WHERE qr_code IS NOT NULL AND TRIM(qr_code)<>'' AND active=1";
    if ($branch !== 'all') $sql .= ' AND LOWER(TRIM(branch))=LOWER(TRIM(?))';
    $sql .= ' GROUP BY branch, location, qr_code ORDER BY code, location';
    $stmt = $conn->prepare($sql);
    if ($branch !== 'all') $stmt->bind_param('s', $branch);
    $stmt->execute();
    return $stmt->get_result();
}

function getDailyInspectionQRRecord($code, $branch)
{
    return getUniqueQRRecord('SELECT qr_code AS code, branch, location, GROUP_CONCAT(category ORDER BY category SEPARATOR ", ") AS equipment_type FROM daily_inspection_category_tbl WHERE qr_code=? AND LOWER(TRIM(branch))=LOWER(TRIM(?)) AND active=1 GROUP BY branch,location,qr_code LIMIT 2', $code, $branch);
}

function getDailyInspectionQRRecordByLocation($code, $branch, $location)
{
    global $conn;
    $stmt = $conn->prepare('SELECT qr_code AS code, branch, location, GROUP_CONCAT(category ORDER BY category SEPARATOR ", ") AS equipment_type FROM daily_inspection_category_tbl WHERE qr_code=? AND LOWER(TRIM(branch))=LOWER(TRIM(?)) AND location=? AND active=1 GROUP BY branch,location,qr_code LIMIT 2');
    if (!$stmt) return false;
    $stmt->bind_param('sss', $code, $branch, $location);
    if (!$stmt->execute()) {
        $stmt->close();
        return false;
    }
    $result = $stmt->get_result();
    $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    $stmt->close();
    if (count($rows) > 1) return ['ambiguous' => true];
    return $rows[0] ?? false;
}

function getUniqueQRRecord($sql, $code, $branch)
{
    global $conn;
    $stmt = $conn->prepare($sql);
    if (!$stmt) return false;
    $stmt->bind_param('ss', $code, $branch);
    if (!$stmt->execute()) {
        $stmt->close();
        return false;
    }
    $result = $stmt->get_result();
    if (!$result) {
        $stmt->close();
        return false;
    }
    $rows = [];
    while ($row = $result->fetch_assoc()) $rows[] = $row;
    $stmt->close();
    if (count($rows) > 1) return ['ambiguous' => true];
    if (count($rows) !== 1) return false;
    return $rows[0];
}

function getFireExtinguisherDetailsByCode($code, $branch = null)
{
    global $conn;

    $sql = "
        SELECT
            extinguisher_code,
            location,
            class,
            type,
            branch
        FROM fire_extinguishers_tbl
        WHERE extinguisher_code = ?
          AND archived = 0
    ";

    if ($branch !== null && $branch !== 'all') {
        $sql .= " AND LOWER(TRIM(branch)) = LOWER(TRIM(?)) ";
    }
    $sql .= " ORDER BY extinguisher_id ASC LIMIT 1";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        return false;
    }

    if ($branch !== null && $branch !== 'all') {
        $stmt->bind_param("ss", $code, $branch);
    } else {
        $stmt->bind_param("s", $code);
    }
    $stmt->execute();

    $result = $stmt->get_result();
    $data = $result->fetch_assoc();

    $stmt->close();

    return $data ?: false;
}
