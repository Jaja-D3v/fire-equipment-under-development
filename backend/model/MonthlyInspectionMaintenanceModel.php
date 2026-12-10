<?php
require_once __DIR__ . '/../config/db.php';

function monthlyMaintenanceRows($sql, $types = '', $values = array())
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

function monthlyMaintenanceForms()
{
    return monthlyMaintenanceRows('SELECT id, category, branch FROM monthly_inspection_checklist_category_tbl ORDER BY category, branch');
}

function monthlyMaintenanceForm($id)
{
    $rows = monthlyMaintenanceRows('SELECT id, category, branch FROM monthly_inspection_checklist_category_tbl WHERE id=? LIMIT 1', 'i', array($id));
    return $rows ? $rows[0] : false;
}

function monthlyMaintenanceSaveForm($id, $category, $branch)
{
    global $conn;
    if ($id > 0) {
        $stmt = mysqli_prepare($conn, 'UPDATE monthly_inspection_checklist_category_tbl SET category=?, branch=? WHERE id=?');
        mysqli_stmt_bind_param($stmt, 'ssi', $category, $branch, $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        return $id;
    }
    $stmt = mysqli_prepare($conn, 'INSERT INTO monthly_inspection_checklist_category_tbl (category, branch) VALUES (?, ?)');
    mysqli_stmt_bind_param($stmt, 'ss', $category, $branch);
    mysqli_stmt_execute($stmt);
    $savedId = (int) mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);
    return $savedId;
}

function monthlyMaintenanceDeleteForm($id)
{
    global $conn;
    $stmt = mysqli_prepare($conn, 'DELETE FROM monthly_inspection_checklist_category_tbl WHERE id=?');
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $deleted = mysqli_stmt_affected_rows($stmt) === 1;
    mysqli_stmt_close($stmt);
    return $deleted;
}

function monthlyMaintenanceCheckpoints($categoryId)
{
    return monthlyMaintenanceRows('SELECT id, category_id, checkpoint FROM monthly_checklist_checkpoint_tbl WHERE category_id=? ORDER BY checkpoint', 'i', array($categoryId));
}

function monthlyMaintenanceCheckpoint($id)
{
    $rows = monthlyMaintenanceRows('SELECT id, category_id, checkpoint FROM monthly_checklist_checkpoint_tbl WHERE id=? LIMIT 1', 'i', array($id));
    return $rows ? $rows[0] : false;
}

function monthlyMaintenanceSaveCheckpoint($id, $categoryId, $checkpoint)
{
    global $conn;
    if ($id > 0) {
        $stmt = mysqli_prepare($conn, 'UPDATE monthly_checklist_checkpoint_tbl SET checkpoint=? WHERE id=? AND category_id=?');
        mysqli_stmt_bind_param($stmt, 'sii', $checkpoint, $id, $categoryId);
        mysqli_stmt_execute($stmt);
        $saved = mysqli_stmt_affected_rows($stmt) >= 0;
        mysqli_stmt_close($stmt);
        return $saved;
    }
    $stmt = mysqli_prepare($conn, 'INSERT INTO monthly_checklist_checkpoint_tbl (category_id, checkpoint) VALUES (?, ?)');
    mysqli_stmt_bind_param($stmt, 'is', $categoryId, $checkpoint);
    mysqli_stmt_execute($stmt);
    $saved = (int) mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);
    return $saved;
}

function monthlyMaintenanceDeleteCheckpoint($id, $categoryId)
{
    global $conn;
    $stmt = mysqli_prepare($conn, 'DELETE FROM monthly_checklist_checkpoint_tbl WHERE id=? AND category_id=?');
    mysqli_stmt_bind_param($stmt, 'ii', $id, $categoryId);
    mysqli_stmt_execute($stmt);
    $deleted = mysqli_stmt_affected_rows($stmt) === 1;
    mysqli_stmt_close($stmt);
    return $deleted;
}
