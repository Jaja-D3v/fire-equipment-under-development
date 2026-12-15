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

function dailyInspectionNoWorkCategories($branch, $date = '')
{
    global $conn;
    if ($date === '') $date = date('Y-m-d');
    $stmt = mysqli_prepare($conn, 'SELECT DISTINCT c.category FROM daily_inspection_no_work_dates n INNER JOIN daily_inspection_category_tbl c ON c.category_id=n.category_id WHERE c.active=1 AND n.branch=? AND n.no_work_date=?');
    mysqli_stmt_bind_param($stmt, 'ss', $branch, $date);
    mysqli_stmt_execute($stmt);
    $rows = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    return array_column($rows, 'category');
}

function dailyInspectionSubmit($branch, $location, $code, $answers, $actor)
{
    global $conn;
    mysqli_begin_transaction($conn);
    try {
        $rows = dailyInspectionRows($branch, $location, $code, true);
        if (!$rows) throw new RuntimeException('The Daily Inspection checklist is unavailable.');
        $noWorkCategories = dailyInspectionNoWorkCategories($branch);
        if ($noWorkCategories) {
            $blocked = array_flip($noWorkCategories);
            $rows = array_values(array_filter($rows, function ($row) use ($blocked) {
                return !isset($blocked[$row['category']]);
            }));
            if (!$rows) throw new RuntimeException('This Daily Inspection is blocked because its category is marked as No Work today.');
        }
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

function dailyInspectionReview($transactionId, $role, $sessionBranch)
{
    global $conn;

    $transactionId = (int)$transactionId;
    $role = strtolower(trim((string)$role));
    $sessionBranch = trim((string)$sessionBranch);
    if ($transactionId <= 0 || !in_array($role, array('admin', 'inspector', 'super admin'), true)) return false;

    $summarySql = 'SELECT t.category,t.branch,t.inspection_id,t.status,t.submitted_by,t.submitted_at,
                          COALESCE(NULLIF(r.location, \'\'), c.location, \'\') AS location,
                          c.qr_code
                   FROM transactions_tbl t
                   LEFT JOIN daily_inspection_roster_tbl r ON r.transaction_id=t.transaction_id
                   LEFT JOIN daily_parameter_tbl p ON p.id=t.parameter_id
                   LEFT JOIN daily_inspection_category_tbl c ON c.category_id=p.category_id
                   WHERE t.transaction_id=? AND t.transaction_type=\'daily_inspection\'
                     AND (? IN (\'admin\',\'super admin\') OR LOWER(TRIM(t.branch))=LOWER(TRIM(?)))
                   LIMIT 1';
    $summaryStmt = mysqli_prepare($conn, $summarySql);
    mysqli_stmt_bind_param($summaryStmt, 'iss', $transactionId, $role, $sessionBranch);
    mysqli_stmt_execute($summaryStmt);
    $summaryResult = mysqli_stmt_get_result($summaryStmt);
    $summary = mysqli_fetch_assoc($summaryResult);
    mysqli_free_result($summaryResult);
    mysqli_stmt_close($summaryStmt);
    if (!$summary) return false;

    $itemsSql = 'SELECT t.transaction_id,r.parameter_id,r.parameter_name,
                        COALESCE(NULLIF(r.location, \'\'), c.location, \'\') AS location,
                        w.id AS checklist_id,w.what_to_check,w.how_to_check,answer.status,
                        correction.id AS correction_id,correction.corrected_by,correction.corrected_at
                 FROM transactions_tbl t
                 INNER JOIN daily_inspection_roster_tbl r ON r.transaction_id=t.transaction_id
                 LEFT JOIN daily_parameter_tbl p ON p.id=r.parameter_id
                 LEFT JOIN daily_inspection_category_tbl c ON c.category_id=p.category_id
                 LEFT JOIN daily_what_to_check_tbl w ON w.parameter_id=r.parameter_id
                 LEFT JOIN daily_inspections_what_to_check_tbl answer
                    ON answer.transaction_id=t.transaction_id AND answer.what_to_check_id=w.id
                 LEFT JOIN daily_inspection_corrections_tbl correction
                    ON correction.transaction_id=t.transaction_id AND correction.parameter_id=r.parameter_id
                    AND correction.what_to_check_id=w.id
                 WHERE t.transaction_type=\'daily_inspection\'
                   AND t.branch=? AND t.category=? AND t.inspection_id=?
                   AND COALESCE(NULLIF(r.location, \'\'), c.location, \'\')=?
                 ORDER BY r.display_order,r.parameter_id,w.id';
    $itemsStmt = mysqli_prepare($conn, $itemsSql);
    mysqli_stmt_bind_param($itemsStmt, 'ssis', $summary['branch'], $summary['category'], $summary['inspection_id'], $summary['location']);
    mysqli_stmt_execute($itemsStmt);
    $itemsResult = mysqli_stmt_get_result($itemsStmt);
    $items = mysqli_fetch_all($itemsResult, MYSQLI_ASSOC);
    mysqli_free_result($itemsResult);
    mysqli_stmt_close($itemsStmt);

    $summary['items'] = $items;
    return $summary;
}

function dailyInspectionEvaluate($transactionId, $decision, $reviewer, $rejectionReason, $role, $sessionBranch)
{
    global $conn;

    $transactionId = (int)$transactionId;
    $decision = strtolower(trim((string)$decision));
    $reviewer = trim((string)$reviewer);
    $rejectionReason = trim((string)$rejectionReason);
    $role = strtolower(trim((string)$role));
    $sessionBranch = trim((string)$sessionBranch);

    if ($transactionId <= 0 || $reviewer === '' || !in_array($role, array('admin', 'super admin'), true)) {
        throw new RuntimeException('You are not allowed to evaluate this Daily Inspection.');
    }
    if (!in_array($decision, array('approved', 'rejected'), true)) {
        throw new RuntimeException('Invalid Daily Inspection decision.');
    }
    if ($decision === 'rejected' && ($rejectionReason === '' || strlen($rejectionReason) > 1000 || preg_match('//u', $rejectionReason) !== 1)) {
        throw new RuntimeException('A valid rejection reason is required.');
    }

    mysqli_begin_transaction($conn);
    try {
        $summarySql = 'SELECT t.category,t.branch,t.inspection_id,
                              COALESCE(NULLIF(r.location, \'\'), c.location, \'\') AS location
                       FROM transactions_tbl t
                       LEFT JOIN daily_inspection_roster_tbl r ON r.transaction_id=t.transaction_id
                       LEFT JOIN daily_parameter_tbl p ON p.id=t.parameter_id
                       LEFT JOIN daily_inspection_category_tbl c ON c.category_id=p.category_id
                       WHERE t.transaction_id=? AND t.transaction_type=\'daily_inspection\'
                       LIMIT 1 FOR UPDATE';
        $summaryStmt = mysqli_prepare($conn, $summarySql);
        mysqli_stmt_bind_param($summaryStmt, 'i', $transactionId);
        mysqli_stmt_execute($summaryStmt);
        $summaryResult = mysqli_stmt_get_result($summaryStmt);
        $summary = mysqli_fetch_assoc($summaryResult);
        mysqli_free_result($summaryResult);
        mysqli_stmt_close($summaryStmt);
        if (!$summary) throw new RuntimeException('Daily Inspection not found.');
        if ($role !== 'super admin' && strcasecmp($summary['branch'], $sessionBranch) !== 0) {
            throw new RuntimeException('This branch is not authorized.');
        }

        $groupSql = 'SELECT t.transaction_id,t.status
                     FROM transactions_tbl t
                     LEFT JOIN daily_inspection_roster_tbl r ON r.transaction_id=t.transaction_id
                     LEFT JOIN daily_parameter_tbl p ON p.id=t.parameter_id
                     LEFT JOIN daily_inspection_category_tbl c ON c.category_id=p.category_id
                     WHERE t.transaction_type=\'daily_inspection\'
                       AND t.branch=? AND t.category=? AND t.inspection_id=?
                       AND COALESCE(NULLIF(r.location, \'\'), c.location, \'\')=?
                     FOR UPDATE';
        $groupStmt = mysqli_prepare($conn, $groupSql);
        mysqli_stmt_bind_param($groupStmt, 'ssis', $summary['branch'], $summary['category'], $summary['inspection_id'], $summary['location']);
        mysqli_stmt_execute($groupStmt);
        $groupResult = mysqli_stmt_get_result($groupStmt);
        $transactionIds = array();
        while ($row = mysqli_fetch_assoc($groupResult)) {
            if (strtolower((string)$row['status']) !== 'pending') throw new RuntimeException('This Daily Inspection has already been evaluated.');
            $transactionIds[] = (int)$row['transaction_id'];
        }
        mysqli_free_result($groupResult);
        mysqli_stmt_close($groupStmt);
        if (!$transactionIds) throw new RuntimeException('Daily Inspection not found.');
        if ($decision === 'approved') {
            $correctionErrors = dailyInspectionCorrectionValidationErrors($transactionIds);
            if ($correctionErrors) throw new RuntimeException(implode(' ', $correctionErrors));
        }

        $status = ucfirst($decision);
        $storedReason = $decision === 'rejected' ? $rejectionReason : null;
        $updateStmt = mysqli_prepare($conn, "UPDATE transactions_tbl SET status=?,reviewed_by=?,reviewed_at=NOW(),rejection_reason=? WHERE transaction_id=? AND transaction_type='daily_inspection' AND status='pending'");
        foreach ($transactionIds as $groupTransactionId) {
            mysqli_stmt_bind_param($updateStmt, 'sssi', $status, $reviewer, $storedReason, $groupTransactionId);
            mysqli_stmt_execute($updateStmt);
            if (mysqli_stmt_affected_rows($updateStmt) !== 1) throw new RuntimeException('This Daily Inspection has already been evaluated.');
        }
        mysqli_stmt_close($updateStmt);
        mysqli_commit($conn);
        return array('decision' => $status, 'transactions' => count($transactionIds));
    } catch (Throwable $error) {
        mysqli_rollback($conn);
        throw $error;
    }
}

function dailyInspectionGroupReview($category, $branch, $inspectionDate, $status, $role, $sessionBranch)
{
    global $conn;

    $category = trim((string)$category);
    $branch = trim((string)$branch);
    $inspectionDate = trim((string)$inspectionDate);
    $status = strtolower(trim((string)$status));
    $role = strtolower(trim((string)$role));
    $sessionBranch = trim((string)$sessionBranch);
    if ($category === '' || $branch === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $inspectionDate) || !in_array($status, array('pending', 'approved', 'rejected'), true) || !in_array($role, array('admin', 'inspector', 'super admin'), true)) return false;
    if ($role !== 'super admin' && strcasecmp($branch, $sessionBranch) !== 0) return false;

    $summarySql = 'SELECT MAX(c.category) AS category,t.branch,
                          \'Daily Inspection\' AS location,
                          MAX(c.qr_code) AS qr_code,COUNT(DISTINCT t.transaction_id) AS transaction_count,
                          COUNT(DISTINCT COALESCE(NULLIF(r.location, \'\'), c.location, \'\')) AS location_count,
                          DATE(COALESCE(MAX(r.inspection_date), MAX(t.submitted_at))) AS inspection_date,
                          LOWER(MAX(t.status)) AS status,
                          MAX(t.submitted_at) AS submitted_at
                   FROM transactions_tbl t
                   INNER JOIN daily_parameter_tbl p ON p.id=t.parameter_id
                   LEFT JOIN daily_inspection_roster_tbl r ON r.transaction_id=t.transaction_id
                   LEFT JOIN daily_inspection_category_tbl c ON c.category_id=p.category_id
                   WHERE t.transaction_type=\'daily_inspection\' AND LOWER(t.status)=?
                     AND t.category=? AND t.branch=?
                     AND DATE(COALESCE(r.inspection_date, t.submitted_at))=?
                   GROUP BY t.category,t.branch,DATE(COALESCE(r.inspection_date, t.submitted_at))';
    $summaryStmt = mysqli_prepare($conn, $summarySql);
    mysqli_stmt_bind_param($summaryStmt, 'ssss', $status, $category, $branch, $inspectionDate);
    mysqli_stmt_execute($summaryStmt);
    $summaryResult = mysqli_stmt_get_result($summaryStmt);
    $summary = mysqli_fetch_assoc($summaryResult);
    mysqli_free_result($summaryResult);
    mysqli_stmt_close($summaryStmt);
    if (!$summary) return false;

    $itemsSql = 'SELECT t.transaction_id,t.inspection_id,t.submitted_by,t.submitted_at,
                        r.parameter_id,COALESCE(NULLIF(r.parameter_name, \'\'), p.parameter) AS parameter_name,
                        c.qr_code,
                        COALESCE(NULLIF(r.location, \'\'), c.location, \'\') AS location,
                        w.id AS checklist_id,w.what_to_check,w.how_to_check,answer.status,
                        correction.id AS correction_id,correction.corrected_by,correction.corrected_at
                 FROM transactions_tbl t
                 INNER JOIN daily_parameter_tbl p ON p.id=t.parameter_id
                 INNER JOIN daily_inspection_roster_tbl r ON r.transaction_id=t.transaction_id
                 LEFT JOIN daily_inspection_category_tbl c ON c.category_id=p.category_id
                 LEFT JOIN daily_what_to_check_tbl w ON w.parameter_id=r.parameter_id
                 LEFT JOIN daily_inspections_what_to_check_tbl answer
                    ON answer.transaction_id=t.transaction_id AND answer.what_to_check_id=w.id
                 LEFT JOIN daily_inspection_corrections_tbl correction
                    ON correction.transaction_id=t.transaction_id AND correction.parameter_id=r.parameter_id
                    AND correction.what_to_check_id=w.id
                 WHERE t.transaction_type=\'daily_inspection\' AND LOWER(t.status)=?
                   AND t.category=? AND t.branch=?
                   AND DATE(COALESCE(r.inspection_date, t.submitted_at))=?
                 ORDER BY location,t.submitted_at,t.transaction_id,r.display_order,r.parameter_id,w.id';
    $itemsStmt = mysqli_prepare($conn, $itemsSql);
    mysqli_stmt_bind_param($itemsStmt, 'ssss', $status, $category, $branch, $inspectionDate);
    mysqli_stmt_execute($itemsStmt);
    $itemsResult = mysqli_stmt_get_result($itemsStmt);
    $summary['items'] = mysqli_fetch_all($itemsResult, MYSQLI_ASSOC);
    mysqli_free_result($itemsResult);
    mysqli_stmt_close($itemsStmt);
    return $summary;
}

function dailyInspectionCorrectionValidationErrors($transactionIds)
{
    global $conn;

    $ids = array_values(array_unique(array_filter(array_map('intval', (array) $transactionIds))));
    if (!$ids) return array();
    $idList = implode(',', $ids);
    $sql = "SELECT correction.transaction_id,correction.parameter_id,correction.what_to_check_id,
                   answer.id AS answer_id,answer.status AS answer_status,
                   t.transaction_id AS daily_transaction_id
            FROM daily_inspection_corrections_tbl correction
            LEFT JOIN transactions_tbl t ON t.transaction_id=correction.transaction_id
                AND t.transaction_type='daily_inspection'
            LEFT JOIN daily_inspections_what_to_check_tbl answer
                ON answer.transaction_id=correction.transaction_id
                AND answer.parameter_id=correction.parameter_id
                AND answer.what_to_check_id=correction.what_to_check_id
            WHERE correction.transaction_id IN ($idList)";
    $result = mysqli_query($conn, $sql);
    $errors = array();
    while ($row = mysqli_fetch_assoc($result)) {
        $item = 'transaction ' . $row['transaction_id'] . ', checklist item ' . $row['what_to_check_id'];
        if (!$row['daily_transaction_id'] || !$row['answer_id']) {
            $errors[] = 'Correction tracking does not match an actual Daily Inspection checklist item (' . $item . ').';
        } elseif (strcasecmp((string) $row['answer_status'], 'Good') !== 0) {
            $errors[] = 'A corrected Daily Inspection checklist item is not currently Good (' . $item . ').';
        }
    }
    mysqli_free_result($result);
    return array_values(array_unique($errors));
}

function dailyInspectionSaveCorrection($transactionId, $parameterId, $checklistId, $checked, $actor, $role, $sessionBranch)
{
    global $conn;

    $transactionId = (int) $transactionId;
    $parameterId = (int) $parameterId;
    $checklistId = (int) $checklistId;
    $actor = trim((string) $actor);
    $role = strtolower(trim((string) $role));
    $sessionBranch = trim((string) $sessionBranch);
    if (
        $transactionId <= 0 || $parameterId <= 0 || $checklistId <= 0 || !is_bool($checked)
        || $actor === '' || strlen($actor) > 50 || !in_array($role, array('admin', 'super admin'), true)
    ) {
        throw new RuntimeException('Invalid Daily Inspection correction request.');
    }

    mysqli_begin_transaction($conn);
    try {
        $transactionStmt = mysqli_prepare($conn, "SELECT transaction_id,branch,status
            FROM transactions_tbl WHERE transaction_id=? AND transaction_type='daily_inspection' FOR UPDATE");
        mysqli_stmt_bind_param($transactionStmt, 'i', $transactionId);
        mysqli_stmt_execute($transactionStmt);
        $transaction = mysqli_fetch_assoc(mysqli_stmt_get_result($transactionStmt));
        mysqli_stmt_close($transactionStmt);
        if (!$transaction || strtolower((string) $transaction['status']) !== 'pending') {
            throw new RuntimeException('Only pending Daily Inspection submissions can be corrected.');
        }
        if ($role !== 'super admin' && strcasecmp($transaction['branch'], $sessionBranch) !== 0) {
            throw new RuntimeException('This branch is not authorized.');
        }

        $answerStmt = mysqli_prepare($conn, 'SELECT id,status FROM daily_inspections_what_to_check_tbl
            WHERE transaction_id=? AND parameter_id=? AND what_to_check_id=? FOR UPDATE');
        mysqli_stmt_bind_param($answerStmt, 'iii', $transactionId, $parameterId, $checklistId);
        mysqli_stmt_execute($answerStmt);
        $answer = mysqli_fetch_assoc(mysqli_stmt_get_result($answerStmt));
        mysqli_stmt_close($answerStmt);
        if (!$answer) throw new RuntimeException('This checklist item does not belong to the selected Daily Inspection submission.');

        $correctionStmt = mysqli_prepare($conn, 'SELECT id FROM daily_inspection_corrections_tbl
            WHERE transaction_id=? AND what_to_check_id=? FOR UPDATE');
        mysqli_stmt_bind_param($correctionStmt, 'ii', $transactionId, $checklistId);
        mysqli_stmt_execute($correctionStmt);
        $correction = mysqli_fetch_assoc(mysqli_stmt_get_result($correctionStmt));
        mysqli_stmt_close($correctionStmt);
        $isCorrected = (bool) $correction;

        if ($isCorrected && strcasecmp((string) $answer['status'], 'Good') !== 0) {
            throw new RuntimeException('Correction tracking is inconsistent. Approval remains blocked until it is resolved.');
        }
        if ($checked) {
            if ($isCorrected) {
                mysqli_commit($conn);
                return array('corrected' => true, 'message' => 'Correction is already saved.');
            }
            if (strcasecmp((string) $answer['status'], 'No Good') !== 0) {
                throw new RuntimeException('Only No Good checklist items can be corrected.');
            }
            $updateStmt = mysqli_prepare($conn, "UPDATE daily_inspections_what_to_check_tbl SET status='Good' WHERE id=? AND status='No Good'");
            mysqli_stmt_bind_param($updateStmt, 'i', $answer['id']);
            mysqli_stmt_execute($updateStmt);
            if (mysqli_stmt_affected_rows($updateStmt) !== 1) throw new RuntimeException('Checklist result changed before the correction could be saved.');
            mysqli_stmt_close($updateStmt);
            $insertStmt = mysqli_prepare($conn, 'INSERT INTO daily_inspection_corrections_tbl
                (transaction_id,parameter_id,what_to_check_id,corrected_by) VALUES (?,?,?,?)');
            mysqli_stmt_bind_param($insertStmt, 'iiis', $transactionId, $parameterId, $checklistId, $actor);
            mysqli_stmt_execute($insertStmt);
            mysqli_stmt_close($insertStmt);
        } else {
            if (!$isCorrected) throw new RuntimeException('This checklist item has no correction to clear.');
            $updateStmt = mysqli_prepare($conn, "UPDATE daily_inspections_what_to_check_tbl SET status='No Good' WHERE id=? AND status='Good'");
            mysqli_stmt_bind_param($updateStmt, 'i', $answer['id']);
            mysqli_stmt_execute($updateStmt);
            if (mysqli_stmt_affected_rows($updateStmt) !== 1) throw new RuntimeException('Corrected checklist result is no longer Good.');
            mysqli_stmt_close($updateStmt);
            $deleteStmt = mysqli_prepare($conn, 'DELETE FROM daily_inspection_corrections_tbl WHERE id=?');
            mysqli_stmt_bind_param($deleteStmt, 'i', $correction['id']);
            mysqli_stmt_execute($deleteStmt);
            mysqli_stmt_close($deleteStmt);
        }
        mysqli_commit($conn);
        return array('corrected' => $checked, 'message' => $checked ? 'Correction saved.' : 'Correction cleared.');
    } catch (Throwable $error) {
        mysqli_rollback($conn);
        throw $error;
    }
}

function dailyInspectionEvaluateGroup($category, $branch, $inspectionDate, $decision, $reviewer, $rejectionReason, $role, $sessionBranch)
{
    global $conn;

    $category = trim((string)$category);
    $branch = trim((string)$branch);
    $inspectionDate = trim((string)$inspectionDate);
    $decision = strtolower(trim((string)$decision));
    $reviewer = trim((string)$reviewer);
    $rejectionReason = trim((string)$rejectionReason);
    $role = strtolower(trim((string)$role));
    $sessionBranch = trim((string)$sessionBranch);
    if ($category === '' || $branch === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $inspectionDate) || $reviewer === '' || !in_array($role, array('admin', 'super admin'), true)) throw new RuntimeException('You are not allowed to evaluate this Daily Inspection group.');
    if ($role !== 'super admin' && strcasecmp($branch, $sessionBranch) !== 0) throw new RuntimeException('This branch is not authorized.');
    if (!in_array($decision, array('approved', 'rejected'), true)) throw new RuntimeException('Invalid Daily Inspection decision.');
    if ($decision === 'rejected' && ($rejectionReason === '' || strlen($rejectionReason) > 1000 || preg_match('//u', $rejectionReason) !== 1)) throw new RuntimeException('A valid rejection reason is required.');

    mysqli_begin_transaction($conn);
    try {
        $idsSql = 'SELECT t.transaction_id
                   FROM transactions_tbl t
                   INNER JOIN daily_parameter_tbl p ON p.id=t.parameter_id
                   LEFT JOIN daily_inspection_roster_tbl r ON r.transaction_id=t.transaction_id
                   LEFT JOIN daily_inspection_category_tbl c ON c.category_id=p.category_id
                   WHERE t.transaction_type=\'daily_inspection\' AND LOWER(t.status)=\'pending\'
                     AND t.category=? AND t.branch=?
                     AND DATE(COALESCE(r.inspection_date, t.submitted_at))=?
                   FOR UPDATE';
        $idsStmt = mysqli_prepare($conn, $idsSql);
        mysqli_stmt_bind_param($idsStmt, 'sss', $category, $branch, $inspectionDate);
        mysqli_stmt_execute($idsStmt);
        $idsResult = mysqli_stmt_get_result($idsStmt);
        $transactionIds = array();
        while ($row = mysqli_fetch_assoc($idsResult)) $transactionIds[] = (int)$row['transaction_id'];
        mysqli_free_result($idsResult);
        mysqli_stmt_close($idsStmt);
        if (!$transactionIds) throw new RuntimeException('No pending Daily Inspection submissions were found for this category.');
        if ($decision === 'approved') {
            $correctionErrors = dailyInspectionCorrectionValidationErrors($transactionIds);
            if ($correctionErrors) throw new RuntimeException(implode(' ', $correctionErrors));
        }

        $status = ucfirst($decision);
        $storedReason = $decision === 'rejected' ? $rejectionReason : null;
        $updateStmt = mysqli_prepare($conn, "UPDATE transactions_tbl SET status=?,reviewed_by=?,reviewed_at=NOW(),rejection_reason=? WHERE transaction_id=? AND transaction_type='daily_inspection' AND LOWER(status)='pending'");
        foreach ($transactionIds as $transactionId) {
            mysqli_stmt_bind_param($updateStmt, 'sssi', $status, $reviewer, $storedReason, $transactionId);
            mysqli_stmt_execute($updateStmt);
            if (mysqli_stmt_affected_rows($updateStmt) !== 1) throw new RuntimeException('A Daily Inspection submission was already evaluated.');
        }
        mysqli_stmt_close($updateStmt);
        mysqli_commit($conn);
        return array('decision' => $status, 'transactions' => count($transactionIds));
    } catch (Throwable $error) {
        mysqli_rollback($conn);
        throw $error;
    }
}
