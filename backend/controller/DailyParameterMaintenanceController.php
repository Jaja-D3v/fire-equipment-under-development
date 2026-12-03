<?php
require_once __DIR__ . '/../authentication/only-admin.php';
require_once __DIR__ . '/../model/DailyParameterMaintenanceModel.php';

function dailyParameterJson($status, $data)
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function dailyParameterValue($key)
{
    return trim((string)($_POST[$key] ?? ''));
}

function dailyParameterAuthorizedBranch($branch)
{
    $role = strtolower(trim((string)($_SESSION['Role'] ?? '')));
    $sessionBranch = trim((string)($_SESSION['Branch'] ?? ''));
    return $role === 'super admin' || $sessionBranch === '' || strcasecmp($sessionBranch, $branch) === 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = trim((string)($_GET['action'] ?? ''));
    if ($action === 'check_code') {
        try {
            $code = trim((string)($_GET['code'] ?? ''));
            $id = (int)($_GET['id'] ?? 0);
            if ($code === '' || strlen($code) > 55) dailyParameterJson(200, array('success' => true, 'available' => false, 'message' => 'Enter a valid parameter code.'));
            dailyParameterJson(200, array('success' => true, 'available' => !dailyParameterMaintenanceCodeExists($code, $id)));
        } catch (mysqli_sql_exception $e) {
            error_log('Daily parameter code availability: ' . $e->getMessage());
            dailyParameterJson(500, array('success' => false, 'message' => 'Code availability could not be verified.'));
        }
    }
    if ($action === 'generate_code') {
        try {
            $code = dailyParameterMaintenanceNextAvailableCode((int)($_GET['id'] ?? 0));
            if ($code === false) dailyParameterJson(422, array('success' => false, 'message' => 'No available FP parameter codes remain.'));
            dailyParameterJson(200, array('success' => true, 'code' => $code));
        } catch (mysqli_sql_exception $e) {
            error_log('Daily parameter code generation: ' . $e->getMessage());
            dailyParameterJson(500, array('success' => false, 'message' => 'A parameter code could not be generated.'));
        }
    }
    if ($action === 'list') dailyParameterJson(200, array('success' => true, 'parameters' => dailyParameterMaintenanceParameters(trim((string)($_GET['branch'] ?? '')), trim((string)($_GET['category'] ?? '')), trim((string)($_GET['search'] ?? ''))), 'categories' => dailyParameterMaintenanceCategories(), 'branches' => dailyParameterMaintenanceBranches()));
    if ($action === 'checklist') {
        $id = filter_var($_GET['parameter_id'] ?? null, FILTER_VALIDATE_INT);
        $parameter = $id ? dailyParameterMaintenanceParameter($id) : false;
        if (!$parameter || !dailyParameterAuthorizedBranch($parameter['branch'])) dailyParameterJson(404, array('success' => false, 'message' => 'The selected parameter is unavailable.'));
        dailyParameterJson(200, array('success' => true, 'parameter' => $parameter, 'items' => dailyParameterMaintenanceChecklist($id)));
    }
    dailyParameterJson(400, array('success' => false, 'message' => 'Invalid Daily Parameter request.'));
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') dailyParameterJson(405, array('success' => false, 'message' => 'Unsupported request method.'));
$action = dailyParameterValue('action');
$actor = trim((string)($_SESSION['EmployeeName'] ?? ''));
try {
    if ($action === 'save_parameter') {
        $id = (int)($_POST['id'] ?? 0);
        $code = dailyParameterValue('code');
        $parameter = dailyParameterValue('parameter');
        $category = dailyParameterValue('category');
        $branch = dailyParameterValue('branch');
        $location = dailyParameterValue('location');
        if ($code === '' || strlen($code) > 55 || $parameter === '' || $category === '' || $branch === '' || strlen($parameter) > 150 || strlen($category) > 100 || strlen($branch) > 100 || strlen($location) > 255) dailyParameterJson(422, array('success' => false, 'message' => 'Enter a valid parameter code, parameter, category, branch, and location values.'));
        if (!dailyParameterMaintenanceAcquireCodeLock($code)) dailyParameterJson(503, array('success' => false, 'message' => 'This parameter code is being saved. Try again.'));
        if (dailyParameterMaintenanceCodeExists($code, $id)) {
            dailyParameterMaintenanceReleaseCodeLock($code);
            dailyParameterJson(422, array('success' => false, 'message' => 'This parameter code is already assigned. Enter a different code.'));
        }
        try {
            $savedId = dailyParameterMaintenanceSaveParameter($id, $code, $parameter, $category, $branch, $location, $actor);
        } catch (mysqli_sql_exception $e) {
            dailyParameterMaintenanceReleaseCodeLock($code);
            throw $e;
        }
        dailyParameterMaintenanceReleaseCodeLock($code);
        dailyParameterJson(200, array('success' => true, 'id' => $savedId, 'message' => 'Parameter saved.'));
    }
    if ($action === 'save_checklist') {
        $id = (int)($_POST['id'] ?? 0);
        $parameterId = filter_var($_POST['parameter_id'] ?? null, FILTER_VALIDATE_INT);
        $what = dailyParameterValue('what_to_check');
        $how = dailyParameterValue('how_to_check');
        $parameter = $parameterId ? dailyParameterMaintenanceParameter($parameterId) : false;
        if (!$parameter || !dailyParameterAuthorizedBranch($parameter['branch']) || $what === '' || strlen($what) > 255) dailyParameterJson(422, array('success' => false, 'message' => 'Enter a valid parameter and What to Check item.'));
        dailyParameterJson(200, array('success' => true, 'id' => dailyParameterMaintenanceSaveChecklist($id, $parameterId, $what, $how, $actor), 'message' => 'Checklist item saved.'));
    }
    dailyParameterJson(400, array('success' => false, 'message' => 'Invalid Daily Parameter action.'));
} catch (mysqli_sql_exception $e) {
    error_log('Daily parameter maintenance: ' . $e->getMessage());
    dailyParameterJson(500, array('success' => false, 'message' => 'Daily parameter maintenance could not be saved.'));
}
