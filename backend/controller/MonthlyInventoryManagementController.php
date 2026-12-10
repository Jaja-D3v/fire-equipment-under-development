<?php
require_once __DIR__ . '/../authentication/SessionChecker.php';
require_once __DIR__ . '/../model/MonthlyInventoryManagementModel.php';

function monthlyInventoryJson($status, $payload)
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($payload);
    exit;
}

function monthlyInventoryValue($key)
{
    return trim((string) ($_POST[$key] ?? ''));
}

function monthlyInventoryDate($value)
{
    if ($value === '') return null;
    $date = DateTime::createFromFormat('!Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value ? $value : false;
}

function monthlyInventoryFormAuthorized($form)
{
    $role = strtolower(trim((string) ($_SESSION['Role'] ?? '')));
    if ($role === 'super admin') return true;
    $sessionBranch = trim((string) ($_SESSION['Branch'] ?? ''));
    return $role === 'admin' && $sessionBranch !== '' && $form && strcasecmp($sessionBranch, (string) $form['branch']) === 0;
}

$monthlyInventoryRole = strtolower(trim((string) ($_SESSION['Role'] ?? '')));
if (!in_array($monthlyInventoryRole, array('admin', 'super admin'), true)) {
    monthlyInventoryJson(403, array('success' => false, 'message' => 'Admin or Super Admin permission is required.'));
}

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $action = trim((string) ($_GET['action'] ?? ''));
        if ($action === 'forms') monthlyInventoryJson(200, array('success' => true, 'forms' => monthlyInventoryForms($monthlyInventoryRole === 'super admin' ? '' : trim((string) ($_SESSION['Branch'] ?? '')))));
        if ($action === 'items') {
            $categoryId = (int) ($_GET['category_id'] ?? 0);
            $form = $categoryId > 0 ? monthlyMaintenanceForm($categoryId) : false;
            if (!$form || !monthlyInventoryFormAuthorized($form)) monthlyInventoryJson(404, array('success' => false, 'message' => 'The selected inspection form is unavailable.'));
            monthlyInventoryJson(200, array('success' => true, 'form' => $form, 'items' => monthlyInventoryItems($categoryId, trim((string) ($_GET['search'] ?? '')))));
        }
        monthlyInventoryJson(400, array('success' => false, 'message' => 'Invalid monthly inventory request.'));
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') monthlyInventoryJson(405, array('success' => false, 'message' => 'Unsupported request method.'));
    $action = monthlyInventoryValue('action');
    if ($action === 'save_item') {
        $id = (int) ($_POST['id'] ?? 0);
        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $code = monthlyInventoryValue('code');
        $location = monthlyInventoryValue('location');
        $remarks = monthlyInventoryValue('remarks');
        $type = monthlyInventoryValue('type');
        $conditionStatus = monthlyInventoryValue('condition_status');
        $dateReplaced = monthlyInventoryDate(monthlyInventoryValue('date_replaced'));
        $dateInstalled = monthlyInventoryDate(monthlyInventoryValue('date_installed'));
        if ($categoryId <= 0 || $code === '' || $location === '' || $type === '' || $conditionStatus === '' || strlen($code) > 100 || strlen($location) > 255 || strlen($type) > 100 || strlen($conditionStatus) > 50 || $dateReplaced === false || $dateInstalled === false) monthlyInventoryJson(422, array('success' => false, 'message' => 'Complete the required fields and enter valid dates.'));
        $form = monthlyMaintenanceForm($categoryId);
        if (!$form || !monthlyInventoryFormAuthorized($form)) monthlyInventoryJson(404, array('success' => false, 'message' => 'The selected inspection form is unavailable.'));
        if ($id > 0) {
            $item = monthlyInventoryItem($id);
            if (!$item || (int) $item['category_id'] !== $categoryId) monthlyInventoryJson(404, array('success' => false, 'message' => 'The inventory item was not found for this form.'));
        }
        if (!monthlyInventoryAcquireCodeLock($categoryId, $code)) monthlyInventoryJson(503, array('success' => false, 'message' => 'This item code is being saved. Try again.'));
        try {
            if (monthlyInventoryCodeExists($categoryId, $code, $id)) monthlyInventoryJson(422, array('success' => false, 'message' => 'This item code is already registered for the selected form.'));
            monthlyInventorySave($id, $categoryId, $code, $location, $remarks === '' ? null : $remarks, $type, $dateReplaced, $dateInstalled, $conditionStatus);
        } finally {
            monthlyInventoryReleaseCodeLock($categoryId, $code);
        }
        monthlyInventoryJson(200, array('success' => true, 'message' => $id > 0 ? 'Inventory item updated.' : 'Inventory item added.'));
    }
    if ($action === 'delete_item') {
        $id = (int) ($_POST['id'] ?? 0);
        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $form = $categoryId > 0 ? monthlyMaintenanceForm($categoryId) : false;
        if (!$form || !monthlyInventoryFormAuthorized($form)) monthlyInventoryJson(404, array('success' => false, 'message' => 'The selected inspection form is unavailable.'));
        if ($id <= 0 || $categoryId <= 0 || !monthlyInventoryDelete($id, $categoryId)) monthlyInventoryJson(404, array('success' => false, 'message' => 'The inventory item was not found for this form.'));
        monthlyInventoryJson(200, array('success' => true, 'message' => 'Inventory item deleted.'));
    }
    monthlyInventoryJson(400, array('success' => false, 'message' => 'Invalid monthly inventory action.'));
} catch (mysqli_sql_exception $error) {
    error_log('Monthly inventory management: ' . $error->getMessage());
    if ((int) $error->getCode() === 1451) monthlyInventoryJson(409, array('success' => false, 'message' => 'This inventory item cannot be deleted because it is referenced by inspection history.'));
    monthlyInventoryJson(500, array('success' => false, 'message' => 'Monthly inventory management could not be completed.'));
}
