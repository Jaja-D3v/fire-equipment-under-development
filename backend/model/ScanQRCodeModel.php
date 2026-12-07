<?php

require_once __DIR__ . '/../config/db.php';

function getFireExtinguisherExpirationBadge($expirationDate)
{
    if (!is_string($expirationDate) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $expirationDate)) {
        return null;
    }
    $expiration = DateTimeImmutable::createFromFormat('!Y-m-d', $expirationDate);
    if (!$expiration || $expiration->format('Y-m-d') !== $expirationDate || substr($expirationDate, 0, 4) === '0000') {
        return null;
    }
    $today = new DateTimeImmutable('today');
    $days = $today->diff($expiration)->days;
    if ($expiration < $today) {
        return array('text' => 'Expired ' . $days . ' days ago', 'tone' => 'danger');
    }
    if ($expiration <= $today->modify('+2 months')) {
        return array('text' => 'Expires in ' . $days . ' days', 'tone' => 'warning');
    }
    return null;
}

function getFeInfoByCode($code, $role, $requestedBranch = '')
{
    global $conn;

    $role = strtolower(trim((string) $role));
    $requestedBranch = trim((string) $requestedBranch);

    if (!in_array($role, array('inspector', 'admin', 'super admin'), true)) {
        return false;
    }

    $sql = "SELECT
            extinguisher_id,
            extinguisher_code,
            location,
            type,
            capacity,
            class,
            branch,
            expiration_date
        FROM fire_extinguishers_tbl
        WHERE extinguisher_code = ?
          AND archived = 0";

    if ($role === 'inspector') {
        $branch = trim((string) ($_SESSION['Branch'] ?? ''));
        if ($branch === '') {
            return false;
        }
        $sql .= " AND LOWER(TRIM(branch)) = LOWER(TRIM(?)) LIMIT 1";
    } elseif ($requestedBranch !== '' && strcasecmp($requestedBranch, 'all') !== 0) {
        // Admin and Super Admin may narrow the lookup to one selected branch.
        $sql .= " AND LOWER(TRIM(branch)) = LOWER(TRIM(?)) LIMIT 1";
    } else {
        // Privileged cross-branch lookups must not pick an arbitrary duplicate code.
        $sql .= " LIMIT 2";
    }

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        return false;
    }

    if ($role === 'inspector') {
        mysqli_stmt_bind_param($stmt, "ss", $code, $branch);
    } elseif ($requestedBranch !== '' && strcasecmp($requestedBranch, 'all') !== 0) {
        mysqli_stmt_bind_param($stmt, "ss", $code, $requestedBranch);
    } else {
        mysqli_stmt_bind_param($stmt, "s", $code);
    }

    if (!mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        return false;
    }
    $result = mysqli_stmt_get_result($stmt);
    if (!$result) {
        mysqli_stmt_close($stmt);
        return false;
    }

    $row = mysqli_fetch_assoc($result);
    if (in_array($role, array('admin', 'super admin'), true) && ($requestedBranch === '' || strcasecmp($requestedBranch, 'all') === 0)) {
        $secondRow = mysqli_fetch_assoc($result);
        if ($secondRow) {
            mysqli_stmt_close($stmt);
            return array('ambiguous' => true);
        }
    }

    mysqli_stmt_close($stmt);
    if ($row) {
        $row['expiration_badge'] = getFireExtinguisherExpirationBadge($row['expiration_date']);
    }
    return $row;
}

function getDailyInspectionLocationsByCode($code, $branch)
{
    global $conn;
    $stmt = mysqli_prepare($conn, 'SELECT branch,location,GROUP_CONCAT(category ORDER BY category SEPARATOR "| ") AS categories FROM daily_inspection_category_tbl WHERE active=1 AND qr_code=? AND LOWER(TRIM(branch))=LOWER(TRIM(?)) GROUP BY branch,location ORDER BY location');
    mysqli_stmt_bind_param($stmt, 'ss', $code, $branch);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    return $rows;
}

function getDailyInspectionBranchesByCode($code, $branch = '')
{
    global $conn;
    $sql = 'SELECT DISTINCT branch FROM daily_inspection_category_tbl WHERE active=1 AND qr_code=?';
    if ($branch !== '') $sql .= ' AND LOWER(TRIM(branch))=LOWER(TRIM(?))';
    $sql .= ' ORDER BY branch';
    $stmt = mysqli_prepare($conn, $sql);
    if ($branch !== '') mysqli_stmt_bind_param($stmt, 'ss', $code, $branch);
    else mysqli_stmt_bind_param($stmt, 's', $code);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    return $rows;
}

function getDailyInspectionLocationChecklist($branch, $location)
{
    global $conn;
    $stmt = mysqli_prepare($conn, 'SELECT c.category,p.id AS parameter_id,p.parameter,p.location AS parameter_location,w.id AS checklist_id,w.what_to_check,w.how_to_check FROM daily_inspection_category_tbl c LEFT JOIN daily_parameter_tbl p ON p.category_id=c.category_id AND p.active=1 LEFT JOIN daily_what_to_check_tbl w ON w.parameter_id=p.id WHERE c.active=1 AND c.branch=? AND c.location=? ORDER BY c.category,p.parameter,w.id');
    mysqli_stmt_bind_param($stmt, 'ss', $branch, $location);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    return $rows;
}
