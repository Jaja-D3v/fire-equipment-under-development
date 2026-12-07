<?php
require_once __DIR__ . '/../config/db.php';

function dailyInspectionRows($branch, $location, $code, $lock = false)
{
    global $conn;
    $sql = 'SELECT c.category_id,c.category,p.id AS parameter_id,p.parameter,p.location AS parameter_location,w.id AS checklist_id,w.what_to_check,w.how_to_check FROM daily_inspection_category_tbl c INNER JOIN daily_parameter_tbl p ON p.category_id=c.category_id AND p.active=1 INNER JOIN daily_what_to_check_tbl w ON w.parameter_id=p.id WHERE c.active=1 AND c.branch=? AND c.location=? AND c.qr_code=? ORDER BY c.category,p.id,w.id';
    if ($lock) $sql .= ' FOR UPDATE';
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'sss', $branch, $location, $code);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
    mysqli_free_result($result);
    mysqli_stmt_close($stmt);
    return $rows;
}

function dailyInspectionBranchesByCode($code, $branch = '')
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
    mysqli_free_result($result);
    mysqli_stmt_close($stmt);
    return $rows;
}

function dailyInspectionSubmit($branch, $location, $code, $answers, $actor)
{
    global $conn;
    mysqli_begin_transaction($conn);
    try {
        $rows = dailyInspectionRows($branch, $location, $code, true);
        if (!$rows) throw new RuntimeException('The Daily Inspection checklist is unavailable.');
        $expected = array();
        $parameters = array();
        foreach ($rows as $row) {
            $key = $row['parameter_id'] . ':' . $row['checklist_id'];
            $expected[$key] = true;
            if (!isset($parameters[$row['parameter_id']])) $parameters[$row['parameter_id']] = $row;
        }
        if (count($answers) !== count($expected)) throw new RuntimeException('Answer every checklist item before submitting.');
        $submitted = array();
        foreach ($answers as $answer) {
            $parameterId = (int)($answer['parameter_id'] ?? 0);
            $checklistId = (int)($answer['checklist_id'] ?? 0);
            $status = trim((string)($answer['status'] ?? ''));
            $key = $parameterId . ':' . $checklistId;
            if (!isset($expected[$key]) || isset($submitted[$key]) || !in_array($status, array('Good', 'No Good', 'N/A'), true)) throw new RuntimeException('Checklist answers are invalid for this location.');
            $submitted[$key] = $status;
        }
        if (count($submitted) !== count($expected)) throw new RuntimeException('Answer every checklist item before submitting.');
        $dateRows = mysqli_query($conn, "SELECT DATE_FORMAT(CURDATE(), '%Y%m%d') AS inspection_id");
        $inspectionId = (int)mysqli_fetch_assoc($dateRows)['inspection_id'];
        mysqli_free_result($dateRows);
        $transactionStmt = mysqli_prepare($conn, "INSERT INTO transactions_tbl (category,branch,inspection_id,transaction_type,status,submitted_by,parameter_id) VALUES (?,?,?,'daily_inspection','pending',?,?)");
        $rosterStmt = mysqli_prepare($conn, 'INSERT INTO daily_inspection_roster_tbl (branch,category,inspection_date,parameter_id,parameter_name,location,display_order,transaction_id,added_by) VALUES (?,?,CURDATE(),?,?,?,?,?,?)');
        $resultStmt = mysqli_prepare($conn, 'INSERT INTO daily_inspections_what_to_check_tbl (parameter_id,transaction_id,what_to_check_id,status,added_by) VALUES (?,?,?,?,?)');
        foreach ($parameters as $parameterId => $parameter) {
            $category = $parameter['category'];
            $parameterId = (int)$parameterId;
            mysqli_stmt_bind_param($transactionStmt, 'ssisi', $category, $branch, $inspectionId, $actor, $parameterId);
            mysqli_stmt_execute($transactionStmt);
            $transactionId = (int)mysqli_insert_id($conn);
            $parameterName = $parameter['parameter'];
            $parameterLocation = $parameter['parameter_location'];
            $displayOrder = $parameterId;
            mysqli_stmt_bind_param($rosterStmt, 'ssissiis', $branch, $category, $parameterId, $parameterName, $parameterLocation, $displayOrder, $transactionId, $actor);
            mysqli_stmt_execute($rosterStmt);
            foreach ($rows as $row) if ((int)$row['parameter_id'] === $parameterId) {
                $checklistId = (int)$row['checklist_id'];
                $status = $submitted[$parameterId . ':' . $checklistId];
                mysqli_stmt_bind_param($resultStmt, 'iiiss', $parameterId, $transactionId, $checklistId, $status, $actor);
                mysqli_stmt_execute($resultStmt);
            }
        }
        mysqli_stmt_close($transactionStmt);
        mysqli_stmt_close($rosterStmt);
        mysqli_stmt_close($resultStmt);
        mysqli_commit($conn);
        return array('parameters' => count($parameters), 'items' => count($expected));
    } catch (Throwable $error) {
        mysqli_rollback($conn);
        throw $error;
    }
}
