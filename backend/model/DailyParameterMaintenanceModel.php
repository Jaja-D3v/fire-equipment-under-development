<?php
require_once __DIR__ . '/../config/db.php';

function dailyParameterMaintenanceRows($sql, $types = '', $values = array())
{
    global $conn;
    $stmt = mysqli_prepare($conn, $sql);
    if ($types !== '') mysqli_stmt_bind_param($stmt, $types, ...$values);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $rows = $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : array();
    if ($result) mysqli_free_result($result);
    mysqli_stmt_close($stmt);
    return $rows;
}

function dailyParameterMaintenanceBranches()
{
    return dailyParameterMaintenanceRows("SELECT DISTINCT value AS branch FROM maintenance_dropdown_tbl WHERE category = 'branch' AND status = 'active' ORDER BY value");
}

function dailyParameterMaintenanceParameters($branch = '', $category = '', $search = '')
{
    $sql = 'SELECT p.*, COUNT(c.id) AS checklist_count FROM daily_parameter_tbl p LEFT JOIN daily_what_to_check_tbl c ON c.parameter_id = p.id WHERE 1=1';
    $types = '';
    $values = array();
    if ($branch !== '') {
        $sql .= ' AND p.branch = ?';
        $types .= 's';
        $values[] = $branch;
    }
    if ($category !== '') {
        $sql .= ' AND p.category = ?';
        $types .= 's';
        $values[] = $category;
    }
    if ($search !== '') {
        $sql .= ' AND (p.parameter LIKE ? OR p.location LIKE ?)';
        $types .= 'ss';
        $values[] = "%$search%";
        $values[] = "%$search%";
    }
    $sql .= ' GROUP BY p.id ORDER BY p.category, p.parameter';
    return dailyParameterMaintenanceRows($sql, $types, $values);
}

function dailyParameterMaintenanceCategories()
{
    return dailyParameterMaintenanceRows('SELECT DISTINCT category FROM daily_parameter_tbl ORDER BY category');
}

function dailyParameterMaintenanceChecklist($parameterId)
{
    return dailyParameterMaintenanceRows('SELECT * FROM daily_what_to_check_tbl WHERE parameter_id = ? ORDER BY id', 'i', array($parameterId));
}

function dailyParameterMaintenanceParameter($parameterId)
{
    $rows = dailyParameterMaintenanceRows('SELECT * FROM daily_parameter_tbl WHERE id = ? LIMIT 1', 'i', array($parameterId));
    return $rows ? $rows[0] : false;
}

function dailyParameterMaintenanceSaveParameter($id, $parameter, $category, $branch, $location, $actor)
{
    global $conn;
    if ($id > 0) {
        $sql = 'UPDATE daily_parameter_tbl SET parameter=?, category=?, branch=?, location=? WHERE id=?';
        $types = 'ssssi';
        $values = array($parameter, $category, $branch, $location, $id);
    } else {
        $sql = 'INSERT INTO daily_parameter_tbl (parameter,category,branch,location,added_by) VALUES (?,?,?,?,?)';
        $types = 'sssss';
        $values = array($parameter, $category, $branch, $location, $actor);
    }
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, $types, ...$values);
    mysqli_stmt_execute($stmt);
    $saved = $id > 0 ? $id : (int)mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);
    return $saved;
}

function dailyParameterMaintenanceSaveChecklist($id, $parameterId, $what, $how, $actor)
{
    global $conn;
    if ($id > 0) {
        $sql = 'UPDATE daily_what_to_check_tbl SET what_to_check=?, how_to_check=? WHERE id=? AND parameter_id=?';
        $types = 'ssii';
        $values = array($what, $how, $id, $parameterId);
    } else {
        $sql = 'INSERT INTO daily_what_to_check_tbl (parameter_id,what_to_check,how_to_check,added_by) VALUES (?,?,?,?)';
        $types = 'isss';
        $values = array($parameterId, $what, $how, $actor);
    }
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, $types, ...$values);
    mysqli_stmt_execute($stmt);
    $saved = $id > 0 ? $id : (int)mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);
    return $saved;
}
