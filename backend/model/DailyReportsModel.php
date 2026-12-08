<?php
require_once __DIR__ . '/../config/db.php';

function dailyReportsForms($branch = '')
{
    global $conn;
    $sql = 'SELECT MIN(category_id) AS category_id,category,branch,GROUP_CONCAT(DISTINCT location ORDER BY category_id SEPARATOR \' · \') AS locations FROM daily_inspection_category_tbl WHERE active=1';
    if ($branch !== '') $sql .= ' AND branch=?';
    $sql .= ' GROUP BY category,branch ORDER BY branch,category';
    $stmt = mysqli_prepare($conn, $sql);
    if ($branch !== '') mysqli_stmt_bind_param($stmt, 's', $branch);
    mysqli_stmt_execute($stmt);
    $rows = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    return $rows;
}
function dailyReportsForm($categoryId, $branch = '')
{
    global $conn;
    $sql = 'SELECT category,branch FROM daily_inspection_category_tbl WHERE category_id=? AND active=1';
    if ($branch !== '') $sql .= ' AND branch=?';
    $sql .= ' LIMIT 1';
    $stmt = mysqli_prepare($conn, $sql);
    if ($branch !== '') mysqli_stmt_bind_param($stmt, 'is', $categoryId, $branch);
    else mysqli_stmt_bind_param($stmt, 'i', $categoryId);
    mysqli_stmt_execute($stmt);
    $selected = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if (!$selected) return false;
    foreach (dailyReportsForms($selected['branch']) as $form) {
        if ($form['category'] === $selected['category'] && $form['branch'] === $selected['branch']) return $form;
    }
    return false;
}

function dailyReportsGroupMembers($form)
{
    global $conn;
    $stmt = mysqli_prepare($conn, 'SELECT category_id,location FROM daily_inspection_category_tbl WHERE active=1 AND category=? AND branch=? ORDER BY category_id');
    mysqli_stmt_bind_param($stmt, 'ss', $form['category'], $form['branch']);
    mysqli_stmt_execute($stmt);
    $rows = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    return $rows;
}
function dailyReportsMonth($form, $start, $end)
{
    global $conn;
    $sql = "SELECT DATE(t.submitted_at) AS day, LOWER(t.status) AS status, COUNT(*) AS records
            FROM transactions_tbl t INNER JOIN daily_parameter_tbl p ON p.id=t.parameter_id
            WHERE t.transaction_type='daily_inspection' AND t.category=? AND t.branch=?
              AND DATE(t.submitted_at) BETWEEN ? AND ? GROUP BY DATE(t.submitted_at),LOWER(t.status)";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'ssss', $form['category'], $form['branch'], $start, $end);
    mysqli_stmt_execute($stmt);
    $status = array();
    foreach (mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC) as $row) {
        $status[$row['day']]['inspection'][] = $row;
    }
    mysqli_stmt_close($stmt);
    $nw = mysqli_prepare($conn, 'SELECT MIN(n.id) AS id,n.no_work_date,MAX(n.reason) AS reason FROM daily_inspection_no_work_dates n INNER JOIN daily_inspection_category_tbl c ON c.category_id=n.category_id WHERE c.active=1 AND c.category=? AND n.branch=? AND n.no_work_date BETWEEN ? AND ? GROUP BY n.no_work_date');
    mysqli_stmt_bind_param($nw, 'ssss', $form['category'], $form['branch'], $start, $end);
    mysqli_stmt_execute($nw);
    foreach (mysqli_fetch_all(mysqli_stmt_get_result($nw), MYSQLI_ASSOC) as $row) $status[$row['no_work_date']]['no_work'] = $row;
    mysqli_stmt_close($nw);
    return $status;
}
function dailyReportsDate($form, $date)
{
    global $conn;
    $sql = "SELECT MAX(t.transaction_id) AS transaction_id,t.category,t.branch,COALESCE(NULLIF(MAX(r.location),''),MAX(c.location),'') AS location,MAX(t.submitted_by) AS inspector,MAX(t.submitted_at) AS inspected_at,LOWER(MAX(t.status)) AS status
            FROM transactions_tbl t INNER JOIN daily_parameter_tbl p ON p.id=t.parameter_id INNER JOIN daily_inspection_category_tbl c ON c.category_id=p.category_id LEFT JOIN daily_inspection_roster_tbl r ON r.transaction_id=t.transaction_id
            WHERE t.transaction_type='daily_inspection' AND t.category=? AND t.branch=? AND DATE(t.submitted_at)=?
            GROUP BY t.category,t.branch,DATE(t.submitted_at),COALESCE(NULLIF(r.location,''),c.location,'')";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'sss', $form['category'], $form['branch'], $date);
    mysqli_stmt_execute($stmt);
    $rows = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    return $rows;
}
function dailyReportsInspectionExists($form, $date)
{
    return count(dailyReportsDate($form, $date)) > 0;
}
function dailyReportsNoWorkSave($form, $date, $reason, $actor, $id = 0)
{
    global $conn;
    mysqli_begin_transaction($conn);
    try {
        if (dailyReportsInspectionExists($form, $date)) throw new RuntimeException('An inspection already exists for this date.');
        foreach (dailyReportsGroupMembers($form) as $member) {
            $existing = mysqli_prepare($conn, 'SELECT id FROM daily_inspection_no_work_dates WHERE category_id=? AND branch=? AND location=? AND no_work_date=? LIMIT 1 FOR UPDATE');
            mysqli_stmt_bind_param($existing, 'isss', $member['category_id'], $form['branch'], $member['location'], $date);
            mysqli_stmt_execute($existing);
            $row = mysqli_fetch_assoc(mysqli_stmt_get_result($existing));
            mysqli_stmt_close($existing);
            if ($row) {
                $stmt = mysqli_prepare($conn, 'UPDATE daily_inspection_no_work_dates SET reason=?,updated_by=? WHERE id=?');
                mysqli_stmt_bind_param($stmt, 'ssi', $reason, $actor, $row['id']);
            } else {
                $stmt = mysqli_prepare($conn, 'INSERT INTO daily_inspection_no_work_dates (category_id,branch,location,no_work_date,reason,created_by) VALUES (?,?,?,?,?,?)');
                mysqli_stmt_bind_param($stmt, 'isssss', $member['category_id'], $form['branch'], $member['location'], $date, $reason, $actor);
            }
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
        mysqli_commit($conn);
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        throw $e;
    }
}
function dailyReportsNoWorkRemove($form, $date)
{
    global $conn;
    try {
        $stmt = mysqli_prepare($conn, 'DELETE n FROM daily_inspection_no_work_dates n INNER JOIN daily_inspection_category_tbl c ON c.category_id=n.category_id WHERE c.category=? AND n.branch=? AND n.no_work_date=?');
        mysqli_stmt_bind_param($stmt, 'sss', $form['category'], $form['branch'], $date);
        mysqli_stmt_execute($stmt);
        $affectedRows = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);
        return array(
            'success' => $affectedRows > 0,
            'affected_rows' => $affectedRows,
            'reason' => $affectedRows > 0 ? 'deleted' : 'not_found'
        );
    } catch (Throwable $error) {
        return array('success' => false, 'affected_rows' => 0, 'reason' => 'error');
    }
}
