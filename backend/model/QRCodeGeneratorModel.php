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

// Monthly QR options come from the active Monthly Inventory categories, not
// from the Monthly Inspection checksheet configuration.
function getMonthlyInventoryQRCategories($branch = '')
{
    global $conn;
    $sql = 'SELECT id, category, branch FROM monthly_inventory_category_tbl WHERE is_archived = 0';
    if ($branch !== '') $sql .= ' AND LOWER(TRIM(branch)) = LOWER(TRIM(?))';
    $sql .= ' ORDER BY category, branch, id';
    $stmt = $conn->prepare($sql);
    if (!$stmt) return false;
    if ($branch !== '') $stmt->bind_param('s', $branch);
    $stmt->execute();
    return $stmt->get_result();
}

function getMonthlyInventoryQRCategory($categoryId)
{
    global $conn;
    $stmt = $conn->prepare('SELECT id, category, branch FROM monthly_inventory_category_tbl WHERE id = ? AND is_archived = 0 LIMIT 1');
    if (!$stmt) return false;
    $stmt->bind_param('i', $categoryId);
    $stmt->execute();
    $category = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $category ?: false;
}

function getMonthlyInventoryQRBranches()
{
    global $conn;
    return $conn->query("SELECT DISTINCT branch FROM monthly_inventory_category_tbl WHERE is_archived = 0 AND branch IS NOT NULL AND TRIM(branch) <> '' ORDER BY branch");
}

function getMonthlyInventoryQRRows($categoryId, $branch = 'all')
{
    global $conn;
    $categoryId = (int)$categoryId;
    if ($categoryId <= 0) return false;
    $sql = "SELECT mi.id AS item_id, mi.code, mi.code AS display_code,
                   mi.code AS qr_payload,
                   mc.branch, mi.location,
                   COALESCE(NULLIF(TRIM(mi.type), ''), mc.category) AS equipment_type
            FROM monthly_inventory_tbl mi
            INNER JOIN monthly_inventory_category_tbl mc ON mc.id = mi.category_id
            WHERE mi.category_id = ? AND mc.is_archived = 0";
    if ($branch !== 'all') $sql .= ' AND LOWER(TRIM(mc.branch)) = LOWER(TRIM(?))';
    $sql .= ' ORDER BY mi.code, mi.location, mi.id';
    $stmt = $conn->prepare($sql);
    if (!$stmt) return false;
    if ($branch !== 'all') $stmt->bind_param('is', $categoryId, $branch);
    else $stmt->bind_param('i', $categoryId);
    $stmt->execute();
    return $stmt->get_result();
}

function getMonthlyInventoryQRRecord($categoryId, $code, $branch, $itemId = 0)
{
    global $conn;
    $categoryId = (int)$categoryId;
    $itemId = (int)$itemId;
    if ($categoryId <= 0 || $itemId <= 0) return false;
    $sql = "SELECT mi.id AS item_id, mi.code, mi.code AS display_code,
                   mi.code AS qr_payload,
                   mc.branch, mi.location,
                   COALESCE(NULLIF(TRIM(mi.type), ''), mc.category) AS equipment_type
            FROM monthly_inventory_tbl mi
            INNER JOIN monthly_inventory_category_tbl mc ON mc.id = mi.category_id
            WHERE mi.id = ? AND mi.category_id = ? AND mi.code = ?
              AND LOWER(TRIM(mc.branch)) = LOWER(TRIM(?))
              AND mc.is_archived = 0 LIMIT 1";
    $stmt = $conn->prepare($sql);
    if (!$stmt) return false;
    $stmt->bind_param('iiss', $itemId, $categoryId, $code, $branch);
    $stmt->execute();
    $record = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $record ?: false;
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
