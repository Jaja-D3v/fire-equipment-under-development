<?php
require_once __DIR__ . '/../authentication/SessionChecker.php';
require_once __DIR__ . '/../model/DailyReportsModel.php';
header('Content-Type: application/json');
$role = strtolower(trim((string)($_SESSION['Role'] ?? '')));
$sessionBranch = trim((string)($_SESSION['Branch'] ?? ''));
$isManager = in_array($role, array('admin', 'super admin'), true);
$branch = trim((string)($_REQUEST['branch'] ?? ($role === 'super admin' ? '' : $sessionBranch)));
if (!$isManager) $branch = $sessionBranch;
$categoryId = (int)($_REQUEST['category_id'] ?? 0);
$form = dailyReportsForm($categoryId, $branch);
if (!$form) {
    http_response_code(404);
    echo json_encode(array('success' => false, 'message' => 'Daily Inspection form not found.'));
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? 'month';
    if ($action === 'date') {
        echo json_encode(array('success' => true, 'records' => dailyReportsDate($form, (string)$_GET['date'])));
        exit;
    }
    $month = preg_match('/^\d{4}-\d{2}$/', (string)($_GET['month'] ?? '')) ? $_GET['month'] : date('Y-m');
    $start = $month . '-01';
    $end = date('Y-m-t', strtotime($start));
    echo json_encode(array('success' => true, 'form' => $form, 'statuses' => dailyReportsMonth($form, $start, $end), 'can_manage' => $isManager));
    exit;
}
if (!$isManager) {
    http_response_code(403);
    echo json_encode(array('success' => false, 'message' => 'Only Admin and Super Admin can manage No Work dates.'));
    exit;
}
$action = $_POST['action'] ?? '';
$date = (string)($_POST['date'] ?? '');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    http_response_code(422);
    echo json_encode(array('success' => false, 'message' => 'Invalid date.'));
    exit;
}
try {
    if ($action === 'save_nw') {
        $reason = trim((string)($_POST['reason'] ?? ''));
        if ($reason === '') {
            throw new RuntimeException('A No Work reason is required.');
        }
        dailyReportsNoWorkSave($form, $date, $reason, trim((string)$_SESSION['EmployeeName']), (int)($_POST['id'] ?? 0));
    } elseif ($action === 'remove_nw') {
        $removal = dailyReportsNoWorkRemove($form, $date);
        if (!$removal['success']) {
            throw new RuntimeException($removal['reason'] === 'not_found'
                ? 'No Work record not found.'
                : 'Unable to remove the No Work record.');
        }
    } else throw new RuntimeException('Invalid action.');
    echo json_encode(array('success' => true, 'removed' => isset($removal) ? $removal['affected_rows'] : 0));
} catch (Throwable $e) {
    http_response_code(422);
    echo json_encode(array('success' => false, 'message' => $e->getMessage()));
}
