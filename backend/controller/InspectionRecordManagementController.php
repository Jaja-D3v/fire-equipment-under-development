<?php
require_once __DIR__ . '/../authentication/SuperAdminGuard.php';
requireSuperAdminAccess(isset($_GET['action']));
require_once __DIR__ . '/../model/InspectionRecordManagementModel.php';

function inspectionRecordManagementDate($value)
{
    return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : '';
}

// Keep request values in a small allow-list before passing them to the Model's prepared queries.
function inspectionRecordManagementFiltersFromRequest($source)
{
    $modules = array('Fire Extinguisher', 'Chemical Spill Kit', 'Daily Inspection');
    $statuses = array('pending', 'approved', 'rejected', 'mixed');
    $module = trim((string) ($source['module'] ?? ''));
    $status = strtolower(trim((string) ($source['status'] ?? '')));
    return array(
        'search' => substr(trim((string) ($source['search'] ?? '')), 0, 100),
        'module' => in_array($module, $modules, true) ? $module : '',
        'branch' => substr(trim((string) ($source['branch'] ?? '')), 0, 100),
        'status' => in_array($status, $statuses, true) ? $status : '',
        'date' => inspectionRecordManagementDate($source['date'] ?? '')
    );
}

if (empty($_SESSION['inspection_record_management_csrf'])) {
    $_SESSION['inspection_record_management_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update') {
    header('Content-Type: application/json; charset=utf-8');
    if (!is_string($_POST['csrf_token'] ?? null) || !hash_equals($_SESSION['inspection_record_management_csrf'], $_POST['csrf_token'])) {
        http_response_code(403);
        echo json_encode(array('success' => false, 'message' => 'Invalid security token. Reopen the inspection record.'));
        exit;
    }
    $reason = trim((string)($_POST['modification_reason'] ?? ''));
    $payload = json_decode((string)($_POST['payload_json'] ?? ''), true);
    $transactionId = (int)($_POST['transaction_id'] ?? 0);
    if ($transactionId <= 0 || !is_array($payload) || $reason === '' || strlen($reason) > 1000) {
        http_response_code(422);
        echo json_encode(array('success' => false, 'message' => 'A valid modification reason and inspection changes are required.'));
        exit;
    }
    try {
        $result = updateInspectionRecordManagementRecord($transactionId, $payload, $reason, trim((string)($_SESSION['EmployeeName'] ?? $_SESSION['id'] ?? 'Super Admin')));
        echo json_encode(array('success' => true, 'result' => $result));
    } catch (Throwable $error) {
        http_response_code(422);
        echo json_encode(array('success' => false, 'message' => $error->getMessage()));
    }
    exit;
}

if (($_GET['action'] ?? '') === 'details') {
    header('Content-Type: application/json; charset=utf-8');
    $transactionId = (int) ($_GET['transaction_id'] ?? 0);
    $record = $transactionId > 0 ? getInspectionRecordByTransaction($transactionId) : null;
    if (!$record) {
        http_response_code(404);
        echo json_encode(array('success' => false, 'message' => 'Inspection record not found.'));
        exit;
    }
    echo json_encode(array('success' => true, 'data' => $record, 'csrf_token' => $_SESSION['inspection_record_management_csrf']));
    exit;
}

$inspectionRecordManagementFilters = inspectionRecordManagementFiltersFromRequest($_GET);
$inspectionRecordManagementPage = max(1, (int) ($_GET['page'] ?? 1));
$inspectionRecordManagementLimit = 15;
$inspectionRecordManagementTotal = getInspectionRecordManagementTotal($inspectionRecordManagementFilters);
$inspectionRecordManagementPages = max(1, (int) ceil($inspectionRecordManagementTotal / $inspectionRecordManagementLimit));
$inspectionRecordManagementPage = min($inspectionRecordManagementPage, $inspectionRecordManagementPages);
$inspectionRecordManagementRecords = getInspectionRecordManagementPage($inspectionRecordManagementFilters, $inspectionRecordManagementLimit, ($inspectionRecordManagementPage - 1) * $inspectionRecordManagementLimit);
$inspectionRecordManagementBranches = getInspectionRecordManagementBranches();
