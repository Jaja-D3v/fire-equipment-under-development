<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/ActivityLogModel.php';

// Build one historical, transaction-centred dataset. Unlike the approvals list,
// this query deliberately keeps older FE and CSK transactions for accountability.
function inspectionRecordManagementTransactionsSql()
{
    return "(
        SELECT t.transaction_id, t.category AS module, t.transaction_type,
               t.inspection_id AS inspection_reference, t.branch, t.submitted_by,
               t.submitted_at AS submission_date, i.date_inspected AS inspection_date, t.status, i.extinguisher_code AS record_code,
               i.location
        FROM transactions_tbl t
        INNER JOIN inspection_checklist_tbl i
          ON i.inspect_id = t.inspection_id AND i.branch = t.branch
        WHERE t.category = 'Fire Extinguisher' AND t.transaction_type = 'inspection'

        UNION ALL

        SELECT t.transaction_id, t.category AS module, t.transaction_type,
               t.inspection_id AS inspection_reference, t.branch, t.submitted_by,
               t.submitted_at AS submission_date, i.inspection_date AS inspection_date, t.status, i.chemical_spill_kit_code AS record_code,
               i.location
        FROM transactions_tbl t
        INNER JOIN chemical_spill_kit_inspection_tbl i
          ON i.inspection_id = t.inspection_id AND i.branch = t.branch
        WHERE t.category = 'Chemical Spill Kit' AND t.transaction_type = 'inspection'

        UNION ALL

        SELECT MIN(t.transaction_id) AS transaction_id, 'Daily Inspection' AS module,
               'daily_inspection' AS transaction_type, t.inspection_id AS inspection_reference,
               t.branch, GROUP_CONCAT(DISTINCT t.submitted_by ORDER BY t.submitted_by SEPARATOR ', ') AS submitted_by,
               MIN(t.submitted_at) AS submission_date, r.inspection_date AS inspection_date,
               CASE WHEN COUNT(DISTINCT LOWER(t.status)) = 1 THEN MIN(t.status) ELSE 'mixed' END AS status,
               t.category AS record_code,
               COALESCE(NULLIF(r.location, ''), c.location, '') AS location
        FROM transactions_tbl t
        INNER JOIN daily_inspection_roster_tbl r ON r.transaction_id = t.transaction_id
        INNER JOIN daily_parameter_tbl p ON p.id = t.parameter_id
        LEFT JOIN daily_inspection_category_tbl c ON c.category_id = p.category_id
        WHERE t.transaction_type = 'daily_inspection'
        GROUP BY t.inspection_id, t.branch, t.category,
                 COALESCE(NULLIF(r.location, ''), c.location, ''), r.inspection_date
    ) inspection_records";
}

// Return the allow-listed WHERE clause and values shared by the count and page queries.
function inspectionRecordManagementFilters($filters)
{
    $where = array('1 = 1');
    $types = '';
    $values = array();

    if ($filters['module'] !== '') {
        $where[] = 'module = ?';
        $types .= 's';
        $values[] = $filters['module'];
    }
    if ($filters['branch'] !== '') {
        $where[] = 'branch = ?';
        $types .= 's';
        $values[] = $filters['branch'];
    }
    if ($filters['status'] !== '') {
        $where[] = 'LOWER(status) = ?';
        $types .= 's';
        $values[] = $filters['status'];
    }
    if ($filters['date'] !== '') {
        $where[] = 'DATE(inspection_date) = ?';
        $types .= 's';
        $values[] = $filters['date'];
    }
    if ($filters['search'] !== '') {
        $where[] = '(CAST(transaction_id AS CHAR) LIKE ? OR CAST(inspection_reference AS CHAR) LIKE ? OR record_code LIKE ? OR submitted_by LIKE ? OR location LIKE ?)';
        $types .= 'sssss';
        $term = '%' . $filters['search'] . '%';
        $values = array_merge($values, array($term, $term, $term, $term, $term));
    }
    return array(implode(' AND ', $where), $types, $values);
}

// Bind a variable-length prepared-statement parameter list without interpolating values into SQL.
function inspectionRecordManagementBind($stmt, $types, $values)
{
    if ($types === '') return;
    $params = array($types);
    foreach ($values as $key => $value) $params[] = &$values[$key];
    call_user_func_array(array($stmt, 'bind_param'), $params);
}

function getInspectionRecordManagementTotal($filters)
{
    global $conn;
    list($where, $types, $values) = inspectionRecordManagementFilters($filters);
    $stmt = $conn->prepare('SELECT COUNT(*) AS total FROM ' . inspectionRecordManagementTransactionsSql() . ' WHERE ' . $where);
    inspectionRecordManagementBind($stmt, $types, $values);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return (int) $row['total'];
}

function getInspectionRecordManagementPage($filters, $limit, $offset)
{
    global $conn;
    list($where, $types, $values) = inspectionRecordManagementFilters($filters);
    $sql = 'SELECT * FROM ' . inspectionRecordManagementTransactionsSql() . ' WHERE ' . $where
        . ' ORDER BY submission_date DESC, transaction_id DESC LIMIT ? OFFSET ?';
    $stmt = $conn->prepare($sql);
    $types .= 'ii';
    $values[] = $limit;
    $values[] = $offset;
    inspectionRecordManagementBind($stmt, $types, $values);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}

function getInspectionRecordManagementBranches()
{
    global $conn;
    // inspectionRecordManagementTransactionsSql() already returns a complete derived table with its alias.
    $sql = 'SELECT DISTINCT branch FROM ' . inspectionRecordManagementTransactionsSql() . ' WHERE branch <> \'\' ORDER BY branch';
    $result = $conn->query($sql);
    return array_column($result->fetch_all(MYSQLI_ASSOC), 'branch');
}

// Load the real transaction first, then select a fixed handler. Request data never chooses a table.
function getInspectionRecordByTransaction($transactionId)
{
    global $conn;
    $stmt = $conn->prepare('SELECT transaction_id, category, transaction_type FROM transactions_tbl WHERE transaction_id = ? LIMIT 1');
    $stmt->bind_param('i', $transactionId);
    $stmt->execute();
    $transaction = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$transaction) return null;

    $handlers = array(
        'Fire Extinguisher|inspection' => 'getFireExtinguisherRecordByTransaction',
        'Chemical Spill Kit|inspection' => 'getChemicalSpillKitRecordByTransaction'
    );
    $key = $transaction['category'] . '|' . $transaction['transaction_type'];
    // Daily category values are equipment/category names, so their stable discriminator is transaction_type.
    if ($transaction['transaction_type'] === 'daily_inspection') return getDailyInspectionRecordByTransaction((int) $transaction['transaction_id']);
    return isset($handlers[$key]) ? $handlers[$key]((int) $transaction['transaction_id']) : null;
}

function getFireExtinguisherRecordByTransaction($transactionId)
{
    global $conn;
    $sql = "SELECT t.transaction_id,t.category AS module,t.status AS transaction_status,t.submitted_by,t.submitted_at,t.reviewed_by,t.reviewed_at,t.rejection_reason,
                   i.* FROM transactions_tbl t INNER JOIN inspection_checklist_tbl i ON i.inspect_id=t.inspection_id AND i.branch=t.branch
            WHERE t.transaction_id=? AND t.category='Fire Extinguisher' AND t.transaction_type='inspection' LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $transactionId);
    $stmt->execute();
    $record = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $record ? array('module' => 'Fire Extinguisher', 'record' => $record) : null;
}

function getChemicalSpillKitRecordByTransaction($transactionId)
{
    global $conn;
    $sql = "SELECT t.transaction_id,t.category AS module,t.status AS transaction_status,t.submitted_by,t.submitted_at,t.reviewed_by,t.reviewed_at,t.rejection_reason,
                   i.* FROM transactions_tbl t INNER JOIN chemical_spill_kit_inspection_tbl i ON i.inspection_id=t.inspection_id AND i.branch=t.branch
            WHERE t.transaction_id=? AND t.category='Chemical Spill Kit' AND t.transaction_type='inspection' LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $transactionId);
    $stmt->execute();
    $record = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$record) return null;
    // Historical status and remarks stay on the checklist. Current Stock comes from the
    // kit-specific current-inventory row; Required Stocks comes from branch configuration.
    $materials = $conn->prepare(
        'SELECT c.checklist_id, c.material_name, c.current_stocks, c.status, c.remarks,
                cm.current_material_id, cm.current_stock, m.required_stock
         FROM chemical_spill_kit_materials_checklist_tbl c
         LEFT JOIN chemical_spill_kit_current_inventory_materials_tbl cm
           ON cm.chemical_spill_kit_id = ? AND cm.material_name = c.material_name
         LEFT JOIN chemical_spill_kit_materials_tbl m
           ON m.branch COLLATE utf8mb4_general_ci = ?
          AND m.material_name COLLATE utf8mb4_general_ci = c.material_name
          AND m.is_active = 1
         WHERE c.inspection_id = ? ORDER BY c.checklist_id'
    );
    $materials->bind_param('isi', $record['chemical_spill_kit_id'], $record['branch'], $record['inspection_id']);
    $materials->execute();
    $record['materials'] = $materials->get_result()->fetch_all(MYSQLI_ASSOC);
    $materials->close();
    return array('module' => 'Chemical Spill Kit', 'record' => $record);
}

function getDailyInspectionRecordByTransaction($transactionId)
{
    global $conn;
    // The clicked transaction identifies its logical submission: category, branch, date, inspection ID, and location.
    $summarySql = "SELECT t.category,t.branch,t.inspection_id,COALESCE(NULLIF(r.location,''),c.location,'') AS location,r.inspection_date
                   FROM transactions_tbl t INNER JOIN daily_inspection_roster_tbl r ON r.transaction_id=t.transaction_id
                   INNER JOIN daily_parameter_tbl p ON p.id=t.parameter_id
                   LEFT JOIN daily_inspection_category_tbl c ON c.category_id=p.category_id
                   WHERE t.transaction_id=? AND t.transaction_type='daily_inspection' LIMIT 1";
    $stmt = $conn->prepare($summarySql);
    $stmt->bind_param('i', $transactionId);
    $stmt->execute();
    $summary = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$summary) return null;

    $itemsSql = "SELECT t.transaction_id,t.status AS transaction_status,t.submitted_by,t.submitted_at,t.reviewed_by,t.reviewed_at,t.rejection_reason,
                        r.parameter_id,r.parameter_name,w.id AS what_to_check_id,w.what_to_check,w.how_to_check,a.status AS answer_status
                 FROM transactions_tbl t INNER JOIN daily_inspection_roster_tbl r ON r.transaction_id=t.transaction_id
                 INNER JOIN daily_parameter_tbl p ON p.id=r.parameter_id
                 LEFT JOIN daily_inspection_category_tbl c ON c.category_id=p.category_id
                 LEFT JOIN daily_what_to_check_tbl w ON w.parameter_id=r.parameter_id
                 LEFT JOIN daily_inspections_what_to_check_tbl a ON a.transaction_id=t.transaction_id AND a.what_to_check_id=w.id
                 WHERE t.transaction_type='daily_inspection' AND t.category=? AND t.branch=? AND t.inspection_id=?
                   AND r.inspection_date=? AND COALESCE(NULLIF(r.location,''),c.location,'')=?
                 ORDER BY r.display_order,r.parameter_id,w.id";
    $stmt = $conn->prepare($itemsSql);
    $stmt->bind_param('ssiss', $summary['category'], $summary['branch'], $summary['inspection_id'], $summary['inspection_date'], $summary['location']);
    $stmt->execute();
    $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    $summary['items'] = $items;
    return array('module' => 'Daily Inspection', 'record' => $summary);
}

// Reuse the application's append-only activity log. Its 255-character description column
// can retain a concise changed-field summary, but cannot safely preserve full JSON snapshots.
function inspectionRecordManagementLogActivity($actor, $module, $transactionId, $reference, $reason, $oldValues, $newValues)
{
    $changedFields = implode(', ', array_keys($newValues));
    $description = 'IRM | module=' . $module . ' | transaction=' . $transactionId . ' | reference=' . $reference
        . ' | changed=' . $changedFields;
    // The existing activity log has one 255-character description field. Keep stock
    // corrections compact, but retain the material and old/new values before the reason.
    $stockChanges = array();
    foreach ($newValues as $key => $newValue) {
        if (!is_array($newValue) || !array_key_exists('current_stock', $newValue)) continue;
        $oldValue = is_array($oldValues[$key] ?? null) ? ($oldValues[$key]['current_stock'] ?? '') : '';
        if ((string) $oldValue !== (string) $newValue['current_stock']) {
            $stockChanges[] = ($newValue['material'] ?? ('material#' . $key)) . ':' . $oldValue . '->' . $newValue['current_stock'];
        }
    }
    if ($stockChanges) $description .= ' | stock=' . implode(', ', $stockChanges);
    $description .= ' | reason=' . $reason;
    $description = substr($description, 0, 255);
    if (!addActivityLog($actor, 'Update Inspection Record', $description)) {
        throw new RuntimeException('The inspection update could not be recorded in Activity Logs.');
    }
}

function inspectionRecordManagementCurrentStock($value)
{
    if (!is_int($value) && !is_float($value) && !is_string($value)) {
        throw new RuntimeException('Current Stock must be a non-negative number.');
    }
    $value = trim((string) $value);
    if (!preg_match('/^\d+(?:\.\d+)?$/', $value)) {
        throw new RuntimeException('Current Stock must be a non-negative number.');
    }
    list($whole, $fraction) = array_pad(explode('.', $value, 2), 2, '');
    $whole = ltrim($whole, '0');
    $whole = $whole === '' ? '0' : $whole;
    $fraction = rtrim($fraction, '0');
    return $fraction === '' ? $whole : $whole . '.' . $fraction;
}

function updateInspectionRecordManagementRecord($transactionId, $payload, $reason, $actor)
{
    global $conn;
    mysqli_begin_transaction($conn);
    try {
        $stmt = $conn->prepare('SELECT transaction_id,category,branch,inspection_id,transaction_type,status,updated_at FROM transactions_tbl WHERE transaction_id=? FOR UPDATE');
        $stmt->bind_param('i', $transactionId);
        $stmt->execute();
        $transaction = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$transaction) throw new RuntimeException('Inspection transaction was not found.');
        if ($transaction['category'] === 'Fire Extinguisher' && $transaction['transaction_type'] === 'inspection') {
            $result = updateInspectionRecordManagementFireExtinguisher($transaction, $payload, $reason, $actor);
        } elseif ($transaction['category'] === 'Chemical Spill Kit' && $transaction['transaction_type'] === 'inspection') {
            $result = updateInspectionRecordManagementChemicalSpillKit($transaction, $payload, $reason, $actor);
        } elseif ($transaction['transaction_type'] === 'daily_inspection') {
            $result = updateInspectionRecordManagementDaily($transaction, $payload, $reason, $actor);
        } else throw new RuntimeException('This transaction is not editable by Inspection Record Management.');
        mysqli_commit($conn);
        return $result;
    } catch (Throwable $error) {
        mysqli_rollback($conn);
        throw $error;
    }
}

function updateInspectionRecordManagementFireExtinguisher($transaction, $payload, $reason, $actor)
{
    global $conn;
    $allowed = array('is_seal_ok', 'is_pin_ok', 'is_pressure_ok', 'is_hose_ok', 'is_nozzle_ok', 'is_belt_ok', 'is_cylinder_body_ok', 'is_demarcation_line_ok', 'is_signage_ok', 'is_cleaning_of_unit_ok', 'remarks', 'action_taken', 'target_date_of_implementation');
    $fields = is_array($payload['fields'] ?? null) ? $payload['fields'] : array();
    if (array_diff(array_keys($fields), $allowed)) throw new RuntimeException('The request contains a field that cannot be edited.');
    $stmt = $conn->prepare('SELECT * FROM inspection_checklist_tbl WHERE inspect_id=? AND branch=? FOR UPDATE');
    $stmt->bind_param('is', $transaction['inspection_id'], $transaction['branch']);
    $stmt->execute();
    $old = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$old) throw new RuntimeException('Fire Extinguisher inspection record was not found.');
    $oldValues = array();
    $newValues = array();
    foreach ($fields as $field => $value) {
        if (strpos($field, 'is_') === 0) {
            if (!in_array((string)$value, array('0', '1'), true)) throw new RuntimeException('Checklist answers must be Yes or No.');
            $value = (int)$value;
        } elseif ($field === 'target_date_of_implementation') {
            if ($value !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) throw new RuntimeException('Target date is invalid.');
            $value = $value === '' ? null : $value;
        } else {
            $value = trim((string)$value);
            if (strlen($value) > ($field === 'action_taken' ? 50 : 5000)) throw new RuntimeException('An edited value is too long.');
        }
        if ((string)$old[$field] !== (string)$value) {
            $oldValues[$field] = $old[$field];
            $newValues[$field] = $value;
        }
    }
    if (!$newValues) return array('changed' => false, 'message' => 'No changes were submitted.');
    foreach ($newValues as $field => $value) {
        $sql = 'UPDATE inspection_checklist_tbl SET ' . $field . '=? WHERE inspect_id=?';
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(is_int($value) ? 'ii' : 'si', $value, $transaction['inspection_id']);
        $stmt->execute();
        $stmt->close();
    }
    // Do not change FE evaluation fields or transaction review data: this is a Super Admin correction, not a new review.
    inspectionRecordManagementLogActivity($actor, 'Fire Extinguisher', (int)$transaction['transaction_id'], (string)$transaction['inspection_id'], $reason, $oldValues, $newValues);
    return array('changed' => true, 'message' => 'Fire Extinguisher inspection updated. Existing approval status was preserved.');
}

function updateInspectionRecordManagementChemicalSpillKit($transaction, $payload, $reason, $actor)
{
    global $conn;
    $materials = is_array($payload['materials'] ?? null) ? $payload['materials'] : array();
    $header = $conn->prepare('SELECT inspection_id, chemical_spill_kit_id, branch FROM chemical_spill_kit_inspection_tbl WHERE inspection_id=? AND branch=? FOR UPDATE');
    $header->bind_param('is', $transaction['inspection_id'], $transaction['branch']);
    $header->execute();
    $inspection = $header->get_result()->fetch_assoc();
    $header->close();
    if (!$inspection) throw new RuntimeException('Chemical Spill Kit inspection record was not found.');

    $oldValues = array();
    $newValues = array();
    $changes = array();
    $seen = array();
    foreach ($materials as $item) {
        $id = (int)($item['checklist_id'] ?? 0);
        $status = trim((string)($item['status'] ?? ''));
        $remarks = trim((string)($item['remarks'] ?? ''));
        if ($id <= 0 || !in_array($status, array('Good', 'No Good'), true) || strlen($remarks) > 5000) throw new RuntimeException('A Chemical Spill Kit material value is invalid.');
        if (isset($seen[$id])) throw new RuntimeException('A Chemical Spill Kit material was submitted more than once.');
        $seen[$id] = true;
        $stmt = $conn->prepare('SELECT checklist_id,material_name,status,remarks FROM chemical_spill_kit_materials_checklist_tbl WHERE checklist_id=? AND inspection_id=? FOR UPDATE');
        $stmt->bind_param('ii', $id, $transaction['inspection_id']);
        $stmt->execute();
        $old = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$old) throw new RuntimeException('A selected material does not belong to this inspection.');

        // Material name alone is not trusted: the locked kit ID comes from the selected
        // inspection header and scopes the unique current-inventory material row.
        $stockStmt = $conn->prepare('SELECT current_material_id,current_stock FROM chemical_spill_kit_current_inventory_materials_tbl WHERE chemical_spill_kit_id=? AND material_name=? FOR UPDATE');
        $stockStmt->bind_param('is', $inspection['chemical_spill_kit_id'], $old['material_name']);
        $stockStmt->execute();
        $inventory = $stockStmt->get_result()->fetch_assoc();
        $stockStmt->close();
        $submittedStock = $item['current_stock'] ?? null;
        if (!$inventory) {
            if ($submittedStock !== null && $submittedStock !== '') throw new RuntimeException('Current Stock inventory record is missing for ' . $old['material_name'] . '.');
            $stock = null;
        } else {
            $stock = inspectionRecordManagementCurrentStock($submittedStock);
        }

        $oldStock = $inventory['current_stock'] ?? null;
        $stockChanged = $inventory && ($oldStock === null || inspectionRecordManagementCurrentStock($oldStock) !== $stock);
        if ($old['status'] !== $status || (string)$old['remarks'] !== $remarks || $stockChanged) {
            $oldValues[$id] = array('material' => $old['material_name'], 'status' => $old['status'], 'remarks' => $old['remarks'], 'current_stock' => $oldStock);
            $newValues[$id] = array('material' => $old['material_name'], 'status' => $status, 'remarks' => $remarks, 'current_stock' => $stock);
            $changes[] = array('checklist_id' => $id, 'status' => $status, 'remarks' => $remarks, 'current_material_id' => $inventory['current_material_id'] ?? null, 'chemical_spill_kit_id' => $inspection['chemical_spill_kit_id'], 'current_stock' => $stock, 'inspection_changed' => ($old['status'] !== $status || (string)$old['remarks'] !== $remarks), 'stock_changed' => $stockChanged);
        }
    }
    if (!$newValues) return array('changed' => false, 'message' => 'No changes were submitted.');
    foreach ($changes as $change) {
        if ($change['inspection_changed']) {
            $stmt = $conn->prepare('UPDATE chemical_spill_kit_materials_checklist_tbl SET status=?,remarks=? WHERE checklist_id=?');
            $stmt->bind_param('ssi', $change['status'], $change['remarks'], $change['checklist_id']);
            $stmt->execute();
            $stmt->close();
        }
        if ($change['stock_changed']) {
            $stmt = $conn->prepare('UPDATE chemical_spill_kit_current_inventory_materials_tbl SET current_stock=? WHERE current_material_id=? AND chemical_spill_kit_id=?');
            $stmt->bind_param('sii', $change['current_stock'], $change['current_material_id'], $change['chemical_spill_kit_id']);
            $stmt->execute();
            $stmt->close();
        }
    }
    inspectionRecordManagementLogActivity($actor, 'Chemical Spill Kit', (int)$transaction['transaction_id'], (string)$transaction['inspection_id'], $reason, $oldValues, $newValues);
    return array('changed' => true, 'message' => 'Chemical Spill Kit inspection updated. Existing approval status was preserved.');
}

function updateInspectionRecordManagementDaily($transaction, $payload, $reason, $actor)
{
    global $conn;
    $answers = is_array($payload['answers'] ?? null) ? $payload['answers'] : array();
    $summary = getDailyInspectionRecordByTransaction((int)$transaction['transaction_id']);
    if (!$summary) throw new RuntimeException('Daily Inspection record was not found.');
    $group = $summary['record'];
    $oldValues = array();
    $newValues = array();
    $affected = array();
    foreach ($answers as $answer) {
        $transactionId = (int)($answer['transaction_id'] ?? 0);
        $checkId = (int)($answer['what_to_check_id'] ?? 0);
        $status = trim((string)($answer['status'] ?? ''));
        if (!$transactionId || !$checkId || !in_array($status, array('Good', 'No Good', 'N/A'), true)) throw new RuntimeException('A Daily Inspection answer is invalid.');
        $stmt = $conn->prepare("SELECT a.id,a.status,t.transaction_id FROM daily_inspections_what_to_check_tbl a INNER JOIN transactions_tbl t ON t.transaction_id=a.transaction_id INNER JOIN daily_inspection_roster_tbl r ON r.transaction_id=t.transaction_id INNER JOIN daily_parameter_tbl p ON p.id=r.parameter_id LEFT JOIN daily_inspection_category_tbl c ON c.category_id=p.category_id WHERE a.transaction_id=? AND a.what_to_check_id=? AND t.transaction_type='daily_inspection' AND t.category=? AND t.branch=? AND t.inspection_id=? AND r.inspection_date=? AND COALESCE(NULLIF(r.location,''),c.location,'')=? FOR UPDATE");
        $stmt->bind_param('iississ', $transactionId, $checkId, $group['category'], $group['branch'], $group['inspection_id'], $group['inspection_date'], $group['location']);
        $stmt->execute();
        $old = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$old) throw new RuntimeException('A Daily answer is outside the selected logical submission.');
        if ($old['status'] !== $status) {
            $key = $transactionId . ':' . $checkId;
            $oldValues[$key] = array('transaction_id' => $transactionId, 'what_to_check_id' => $checkId, 'status' => $old['status']);
            $newValues[$key] = array('transaction_id' => $transactionId, 'what_to_check_id' => $checkId, 'status' => $status);
            $stmt = $conn->prepare('UPDATE daily_inspections_what_to_check_tbl SET status=? WHERE id=?');
            $stmt->bind_param('si', $status, $old['id']);
            $stmt->execute();
            $stmt->close();
            $affected[$transactionId] = true;
        }
    }
    if (!$newValues) return array('changed' => false, 'message' => 'No changes were submitted.');
    // Only changed answers are written. All grouped transaction statuses and reviewer metadata remain unchanged.
    foreach (array_keys($affected) as $id) {
        inspectionRecordManagementLogActivity($actor, 'Daily Inspection', (int)$id, (string)$group['inspection_id'], $reason, $oldValues, $newValues);
    }
    return array('changed' => true, 'message' => 'Daily Inspection answers updated. Existing approval statuses were preserved.');
}
