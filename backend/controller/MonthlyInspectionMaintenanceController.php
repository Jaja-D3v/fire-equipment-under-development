<?php
require_once __DIR__ . '/../authentication/SessionChecker.php';
require_once __DIR__ . '/../model/MonthlyInspectionMaintenanceModel.php';

function monthlyMaintenanceJson($status, $payload)
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($payload);
    exit;
}

function monthlyMaintenanceValue($key)
{
    return trim((string) ($_POST[$key] ?? ''));
}

if (strtolower(trim((string) ($_SESSION['Role'] ?? ''))) !== 'super admin') {
    monthlyMaintenanceJson(403, array('success' => false, 'message' => 'Super Admin permission is required.'));
}

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $action = trim((string) ($_GET['action'] ?? ''));
        if ($action === 'forms') monthlyMaintenanceJson(200, array('success' => true, 'forms' => monthlyMaintenanceForms()));
        if ($action === 'checkpoints') {
            $categoryId = (int) ($_GET['category_id'] ?? 0);
            $form = $categoryId > 0 ? monthlyMaintenanceForm($categoryId) : false;
            if (!$form) monthlyMaintenanceJson(404, array('success' => false, 'message' => 'The selected inspection form was not found.'));
            monthlyMaintenanceJson(200, array('success' => true, 'form' => $form, 'checkpoints' => monthlyMaintenanceCheckpoints($categoryId)));
        }
        monthlyMaintenanceJson(400, array('success' => false, 'message' => 'Invalid monthly inspection maintenance request.'));
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') monthlyMaintenanceJson(405, array('success' => false, 'message' => 'Unsupported request method.'));
    $action = monthlyMaintenanceValue('action');

    if ($action === 'save_form') {
        $id = (int) ($_POST['id'] ?? 0);
        $category = monthlyMaintenanceValue('category');
        $branch = monthlyMaintenanceValue('branch');
        if ($category === '' || $branch === '' || strlen($category) > 255 || strlen($branch) > 100) monthlyMaintenanceJson(422, array('success' => false, 'message' => 'Enter a valid category and branch.'));
        if ($id > 0 && !monthlyMaintenanceForm($id)) monthlyMaintenanceJson(404, array('success' => false, 'message' => 'The inspection form was not found.'));
        monthlyMaintenanceSaveForm($id, $category, $branch);
        monthlyMaintenanceJson(200, array('success' => true, 'message' => $id > 0 ? 'Inspection form updated.' : 'Inspection form registered.'));
    }

    if ($action === 'delete_form') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0 || !monthlyMaintenanceDeleteForm($id)) monthlyMaintenanceJson(404, array('success' => false, 'message' => 'The inspection form was not found.'));
        monthlyMaintenanceJson(200, array('success' => true, 'message' => 'Inspection form deleted.'));
    }

    if ($action === 'save_checkpoint') {
        $id = (int) ($_POST['id'] ?? 0);
        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $checkpoint = monthlyMaintenanceValue('checkpoint');
        if ($categoryId <= 0 || $checkpoint === '' || strlen($checkpoint) > 255) monthlyMaintenanceJson(422, array('success' => false, 'message' => 'Select a form and enter a valid checkpoint.'));
        if (!monthlyMaintenanceForm($categoryId)) monthlyMaintenanceJson(404, array('success' => false, 'message' => 'The selected inspection form was not found.'));
        if ($id > 0) {
            $existing = monthlyMaintenanceCheckpoint($id);
            if (!$existing || (int) $existing['category_id'] !== $categoryId) monthlyMaintenanceJson(404, array('success' => false, 'message' => 'The checkpoint was not found for this form.'));
        }
        monthlyMaintenanceSaveCheckpoint($id, $categoryId, $checkpoint);
        monthlyMaintenanceJson(200, array('success' => true, 'message' => $id > 0 ? 'Checkpoint updated.' : 'Checkpoint added.'));
    }

    if ($action === 'delete_checkpoint') {
        $id = (int) ($_POST['id'] ?? 0);
        $categoryId = (int) ($_POST['category_id'] ?? 0);
        if ($id <= 0 || $categoryId <= 0 || !monthlyMaintenanceDeleteCheckpoint($id, $categoryId)) monthlyMaintenanceJson(404, array('success' => false, 'message' => 'The checkpoint was not found for this form.'));
        monthlyMaintenanceJson(200, array('success' => true, 'message' => 'Checkpoint deleted.'));
    }

    monthlyMaintenanceJson(400, array('success' => false, 'message' => 'Invalid monthly inspection maintenance action.'));
} catch (mysqli_sql_exception $error) {
    error_log('Monthly inspection maintenance: ' . $error->getMessage());
    if ((int) $error->getCode() === 1062) monthlyMaintenanceJson(422, array('success' => false, 'message' => 'This value is already registered for the selected form or branch.'));
    if ((int) $error->getCode() === 1451) monthlyMaintenanceJson(409, array('success' => false, 'message' => 'This record cannot be deleted because it is used by another monthly inspection record.'));
    monthlyMaintenanceJson(500, array('success' => false, 'message' => 'Monthly inspection maintenance could not be completed.'));
}
