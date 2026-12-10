<?php
require_once __DIR__ . '/MonthlyInspectionMaintenanceModel.php';

function monthlyInventoryRows($sql, $types = '', $values = array())
{
    return monthlyMaintenanceRows($sql, $types, $values);
}

function monthlyInventoryItems($categoryId, $search = '')
{
    $sql = 'SELECT id, category_id, code, location, remarks, type, date_replaced, date_installed, condition_status
            FROM monthly_inventory_tbl WHERE category_id=?';
    $types = 'i';
    $values = array($categoryId);
    if ($search !== '') {
        $sql .= ' AND (code LIKE ? OR location LIKE ? OR type LIKE ? OR condition_status LIKE ? OR remarks LIKE ?)';
        $types .= 'sssss';
        for ($index = 0; $index < 5; $index++) $values[] = '%' . $search . '%';
    }
    $sql .= ' ORDER BY code, location, id';
    return monthlyInventoryRows($sql, $types, $values);
}

function monthlyInventoryForms($branch = '')
{
    $sql = 'SELECT id, category, branch FROM monthly_inspection_checklist_category_tbl';
    $types = '';
    $values = array();
    if ($branch !== '') {
        $sql .= ' WHERE branch=?';
        $types = 's';
        $values[] = $branch;
    }
    $sql .= ' ORDER BY category, branch';
    return monthlyInventoryRows($sql, $types, $values);
}

function monthlyInventoryItem($id)
{
    $rows = monthlyInventoryRows('SELECT id, category_id, code, location, remarks, type, date_replaced, date_installed, condition_status FROM monthly_inventory_tbl WHERE id=? LIMIT 1', 'i', array($id));
    return $rows ? $rows[0] : false;
}

function monthlyInventoryCodeLockName($categoryId, $code)
{
    return 'monthly_inventory_code_' . hash('sha256', $categoryId . '|' . mb_strtolower(trim($code), 'UTF-8'));
}

function monthlyInventoryAcquireCodeLock($categoryId, $code)
{
    $rows = monthlyInventoryRows('SELECT GET_LOCK(?, 5) AS acquired', 's', array(monthlyInventoryCodeLockName($categoryId, $code)));
    return !empty($rows) && (int) $rows[0]['acquired'] === 1;
}

function monthlyInventoryReleaseCodeLock($categoryId, $code)
{
    monthlyInventoryRows('SELECT RELEASE_LOCK(?) AS released', 's', array(monthlyInventoryCodeLockName($categoryId, $code)));
}

function monthlyInventoryCodeExists($categoryId, $code, $excludeId = 0)
{
    $rows = monthlyInventoryRows('SELECT id FROM monthly_inventory_tbl WHERE category_id=? AND LOWER(TRIM(code))=LOWER(?) AND id<>? LIMIT 1', 'isi', array($categoryId, trim($code), $excludeId));
    return !empty($rows);
}

function monthlyInventorySave($id, $categoryId, $code, $location, $remarks, $type, $dateReplaced, $dateInstalled, $conditionStatus)
{
    global $conn;
    if ($id > 0) {
        $stmt = mysqli_prepare($conn, 'UPDATE monthly_inventory_tbl SET code=?, location=?, remarks=?, type=?, date_replaced=?, date_installed=?, condition_status=? WHERE id=? AND category_id=?');
        mysqli_stmt_bind_param($stmt, 'sssssssii', $code, $location, $remarks, $type, $dateReplaced, $dateInstalled, $conditionStatus, $id, $categoryId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        return $id;
    }
    $stmt = mysqli_prepare($conn, 'INSERT INTO monthly_inventory_tbl (category_id, code, location, remarks, type, date_replaced, date_installed, condition_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    mysqli_stmt_bind_param($stmt, 'isssssss', $categoryId, $code, $location, $remarks, $type, $dateReplaced, $dateInstalled, $conditionStatus);
    mysqli_stmt_execute($stmt);
    $savedId = (int) mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);
    return $savedId;
}

function monthlyInventoryDelete($id, $categoryId)
{
    global $conn;
    $stmt = mysqli_prepare($conn, 'DELETE FROM monthly_inventory_tbl WHERE id=? AND category_id=?');
    mysqli_stmt_bind_param($stmt, 'ii', $id, $categoryId);
    mysqli_stmt_execute($stmt);
    $deleted = mysqli_stmt_affected_rows($stmt) === 1;
    mysqli_stmt_close($stmt);
    return $deleted;
}
