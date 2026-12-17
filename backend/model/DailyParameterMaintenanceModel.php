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

function dailyParameterMaintenanceParameterOwnership($parameterId)
{
    $rows = dailyParameterMaintenanceRows(
        'SELECT p.id,p.category_id,c.category,c.branch
         FROM daily_parameter_tbl p
         INNER JOIN daily_inspection_category_tbl c ON c.category_id=p.category_id
         WHERE p.id=? LIMIT 1',
        'i',
        array($parameterId)
    );
    return $rows ? $rows[0] : false;
}

function dailyParameterMaintenanceCodeExists($code, $excludeId = 0)
{
    $rows = dailyParameterMaintenanceRows('SELECT id FROM daily_parameter_tbl WHERE LOWER(TRIM(code)) = LOWER(?) AND id <> ? LIMIT 1', 'si', array(trim($code), $excludeId));
    return !empty($rows);
}

function dailyParameterMaintenanceNextAvailableCode($excludeId = 0)
{
    $rows = dailyParameterMaintenanceRows("SELECT UPPER(TRIM(code)) AS code FROM daily_parameter_tbl WHERE code IS NOT NULL AND UPPER(TRIM(code)) REGEXP '^FP-[0-9]{3}$' AND id <> ?", 'i', array($excludeId));
    $used = array();
    foreach ($rows as $row) $used[$row['code']] = true;
    for ($number = 1; $number <= 999; $number++) {
        $code = 'FP-' . str_pad((string)$number, 3, '0', STR_PAD_LEFT);
        if (!isset($used[$code])) return $code;
    }
    return false;
}

function dailyParameterMaintenanceCodeLockName($code)
{
    return 'daily_parameter_code_' . hash('sha256', strtolower(trim($code)));
}

function dailyParameterMaintenanceAcquireCodeLock($code)
{
    $rows = dailyParameterMaintenanceRows('SELECT GET_LOCK(?, 5) AS acquired', 's', array(dailyParameterMaintenanceCodeLockName($code)));
    return !empty($rows) && (int)$rows[0]['acquired'] === 1;
}

function dailyParameterMaintenanceReleaseCodeLock($code)
{
    dailyParameterMaintenanceRows('SELECT RELEASE_LOCK(?) AS released', 's', array(dailyParameterMaintenanceCodeLockName($code)));
}

function dailyParameterMaintenanceSaveParameter($id, $code, $parameter, $category, $branch, $location, $actor, $ownership = null)
{
    global $conn;
    if ($id > 0) {
        if (!$ownership || (int)$ownership['id'] !== (int)$id || (int)$ownership['category_id'] <= 0 || trim((string)$ownership['branch']) === '') {
            throw new RuntimeException('The selected parameter ownership could not be verified.');
        }
        $sql = 'UPDATE daily_parameter_tbl p
                INNER JOIN daily_inspection_category_tbl c ON c.category_id=p.category_id
                SET p.code=?,p.parameter=?,p.category=c.category,p.branch=c.branch,p.location=?
                WHERE p.id=? AND p.category_id=? AND c.branch=?';
        $types = 'sssiis';
        $values = array($code, $parameter, $location, $id, (int)$ownership['category_id'], $ownership['branch']);
    } else {
        $sql = 'INSERT INTO daily_parameter_tbl (code,parameter,category,branch,location,added_by) VALUES (?,?,?,?,?,?)';
        $types = 'ssssss';
        $values = array($code, $parameter, $category, $branch, $location, $actor);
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

/* Category-form helpers. SQL stays here so the controller only validates input. */
function dailyCategorySetupBranches($allowedBranch = '')
{
    $sql = "SELECT DISTINCT value AS branch FROM maintenance_dropdown_tbl WHERE category='branch' AND status='active'";
    $types = '';
    $values = array();
    if ($allowedBranch !== '') {
        $sql .= ' AND value=?';
        $types .= 's';
        $values[] = $allowedBranch;
    }
    $sql .= ' UNION SELECT DISTINCT branch FROM daily_inspection_category_tbl';
    if ($allowedBranch !== '') {
        $sql .= ' WHERE branch=?';
        $types .= 's';
        $values[] = $allowedBranch;
    }
    $sql .= ' ORDER BY branch';
    return dailyParameterMaintenanceRows($sql, $types, $values);
}

function dailyCategorySetupCategories($branch)
{
    return dailyParameterMaintenanceRows('SELECT category_id, category, branch, location, qr_code, active FROM daily_inspection_category_tbl WHERE branch=? ORDER BY location, category', 's', array($branch));
}

function dailyCategorySetupLocationQrCodes($branch, $location)
{
    return dailyParameterMaintenanceRows('SELECT DISTINCT qr_code FROM daily_inspection_category_tbl WHERE branch=? AND location=?', 'ss', array($branch, $location));
}

function dailyCategorySetupCategoryExists($branch, $location, $category)
{
    return !empty(dailyParameterMaintenanceRows('SELECT category_id FROM daily_inspection_category_tbl WHERE branch=? AND location=? AND category=? LIMIT 1', 'sss', array($branch, $location, $category)));
}

function dailyCategorySetupEditData($categoryId)
{
    $category = dailyCategorySetupCategory($categoryId);
    if (!$category) return false;
    $parameters = dailyParameterMaintenanceRows('SELECT * FROM daily_parameter_tbl WHERE category_id=? ORDER BY id', 'i', array($categoryId));
    foreach ($parameters as $index => $parameter) $parameters[$index]['checklist'] = dailyParameterMaintenanceChecklist($parameter['id']);
    $category['parameters'] = $parameters;
    return $category;
}

function dailyCategorySetupSaveEdit($category, $parameters, $actor)
{
    global $conn;
    mysqli_begin_transaction($conn);
    try {
        $categoryId = (int)$category['category_id'];
        $stmt = mysqli_prepare($conn, 'UPDATE daily_inspection_category_tbl SET category=? WHERE category_id=? AND branch=? AND location=?');
        mysqli_stmt_bind_param($stmt, 'siss', $category['category'], $categoryId, $category['branch'], $category['location']);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $existing = dailyParameterMaintenanceRows('SELECT id FROM daily_parameter_tbl WHERE category_id=?', 'i', array($categoryId));
        $keepParameters = array();
        foreach ($parameters as $parameter) {
            $parameterId = (int)($parameter['id'] ?? 0);
            if ($parameterId > 0) {
                $stmt = mysqli_prepare($conn, 'UPDATE daily_parameter_tbl SET parameter=?, category=?, location=? WHERE id=? AND category_id=?');
                mysqli_stmt_bind_param($stmt, 'sssii', $parameter['parameter'], $category['category'], $parameter['location'], $parameterId, $categoryId);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            } else {
                $stmt = mysqli_prepare($conn, 'INSERT INTO daily_parameter_tbl (parameter,category,category_id,branch,location,added_by,active) VALUES (?,?,?,?,?,?,1)');
                mysqli_stmt_bind_param($stmt, 'ssisss', $parameter['parameter'], $category['category'], $categoryId, $category['branch'], $parameter['location'], $actor);
                mysqli_stmt_execute($stmt);
                $parameterId = (int)mysqli_insert_id($conn);
                mysqli_stmt_close($stmt);
            }
            $keepParameters[$parameterId] = true;
            $existingItems = dailyParameterMaintenanceChecklist($parameterId);
            $keepItems = array();
            foreach ($parameter['checklist'] as $item) {
                $itemId = (int)($item['id'] ?? 0);
                if ($itemId > 0) {
                    $stmt = mysqli_prepare($conn, 'UPDATE daily_what_to_check_tbl SET what_to_check=?,how_to_check=? WHERE id=? AND parameter_id=?');
                    mysqli_stmt_bind_param($stmt, 'ssii', $item['what_to_check'], $item['how_to_check'], $itemId, $parameterId);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                } else {
                    $stmt = mysqli_prepare($conn, 'INSERT INTO daily_what_to_check_tbl (parameter_id,what_to_check,how_to_check,added_by) VALUES (?,?,?,?)');
                    mysqli_stmt_bind_param($stmt, 'isss', $parameterId, $item['what_to_check'], $item['how_to_check'], $actor);
                    mysqli_stmt_execute($stmt);
                    $itemId = (int)mysqli_insert_id($conn);
                    mysqli_stmt_close($stmt);
                }
                $keepItems[$itemId] = true;
            }
            foreach ($existingItems as $item) if (!isset($keepItems[(int)$item['id']])) {
                $stmt = mysqli_prepare($conn, 'DELETE FROM daily_what_to_check_tbl WHERE id=? AND parameter_id=?');
                mysqli_stmt_bind_param($stmt, 'ii', $item['id'], $parameterId);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
        }
        foreach ($existing as $parameter) if (!isset($keepParameters[(int)$parameter['id']])) {
            $stmt = mysqli_prepare($conn, 'DELETE FROM daily_what_to_check_tbl WHERE parameter_id=?');
            mysqli_stmt_bind_param($stmt, 'i', $parameter['id']);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $stmt = mysqli_prepare($conn, 'DELETE FROM daily_parameter_tbl WHERE id=? AND category_id=?');
            mysqli_stmt_bind_param($stmt, 'ii', $parameter['id'], $categoryId);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
        mysqli_commit($conn);
        return $categoryId;
    } catch (Throwable $error) {
        mysqli_rollback($conn);
        throw $error;
    }
}

function dailyCategorySetupCategory($categoryId)
{
    $rows = dailyParameterMaintenanceRows('SELECT category_id, category, branch, location, qr_code, active FROM daily_inspection_category_tbl WHERE category_id=? LIMIT 1', 'i', array($categoryId));
    return $rows ? $rows[0] : false;
}

function dailyCategorySetupAcquireQrLock()
{
    $rows = dailyParameterMaintenanceRows("SELECT GET_LOCK('daily_category_qr', 5) AS acquired");
    return !empty($rows) && (int)$rows[0]['acquired'] === 1;
}

function dailyCategorySetupReleaseQrLock()
{
    dailyParameterMaintenanceRows("SELECT RELEASE_LOCK('daily_category_qr') AS released");
}

function dailyCategorySetupSave($category, $parameters, $actor)
{
    global $conn;
    mysqli_begin_transaction($conn);
    try {
        if (!empty($category['category_id'])) {
            $categoryId = (int)$category['category_id'];
        } else {
            $stmt = mysqli_prepare($conn, 'INSERT INTO daily_inspection_category_tbl (category, branch, location, qr_code, active) VALUES (?,?,?,?,1)');
            mysqli_stmt_bind_param($stmt, 'ssss', $category['category'], $category['branch'], $category['location'], $category['qr_code']);
            mysqli_stmt_execute($stmt);
            $categoryId = (int)mysqli_insert_id($conn);
            mysqli_stmt_close($stmt);
        }

        $parameterStmt = mysqli_prepare($conn, 'INSERT INTO daily_parameter_tbl (parameter, category, category_id, branch, location, added_by, active) VALUES (?,?,?,?,?,?,1)');
        $checklistStmt = mysqli_prepare($conn, 'INSERT INTO daily_what_to_check_tbl (parameter_id, what_to_check, how_to_check, added_by) VALUES (?,?,?,?)');
        foreach ($parameters as $parameter) {
            $parameterName = $parameter['parameter'];
            $parameterLocation = $parameter['location'];
            $categoryName = $category['category'];
            $categoryBranch = $category['branch'];
            mysqli_stmt_bind_param($parameterStmt, 'ssisss', $parameterName, $categoryName, $categoryId, $categoryBranch, $parameterLocation, $actor);
            mysqli_stmt_execute($parameterStmt);
            $parameterId = (int)mysqli_insert_id($conn);
            foreach ($parameter['checklist'] as $item) {
                $what = $item['what_to_check'];
                $how = $item['how_to_check'];
                // Keep the transaction safe even when this model is called outside the controller.
                if (trim($what) === '' || trim($how) === '' || strlen($what) > 255) throw new RuntimeException('Every checklist item requires valid What to Check and How to Check values.');
                mysqli_stmt_bind_param($checklistStmt, 'isss', $parameterId, $what, $how, $actor);
                mysqli_stmt_execute($checklistStmt);
            }
        }
        mysqli_stmt_close($parameterStmt);
        mysqli_stmt_close($checklistStmt);
        mysqli_commit($conn);
        return $categoryId;
    } catch (Throwable $error) {
        mysqli_rollback($conn);
        throw $error;
    }
}
