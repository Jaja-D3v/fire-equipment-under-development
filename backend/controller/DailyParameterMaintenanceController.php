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

function dailyCategorySetupAuthorizedBranch($branch)
{
    return dailyParameterAuthorizedBranch($branch);
}

function dailyCategorySetupValue($value)
{
    return trim((string)$value);
}

function dailyCategorySetupParameters($json)
{
    $parameters = json_decode((string)$json, true);
    return is_array($parameters) ? $parameters : false;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = trim((string)($_GET['action'] ?? ''));
    if ($action === 'category_options') {
        $branch = trim((string)($_GET['branch'] ?? ''));
        if ($branch !== '' && !dailyCategorySetupAuthorizedBranch($branch)) dailyParameterJson(403, array('success' => false, 'message' => 'You are not allowed to view that branch.'));
        dailyParameterJson(200, array('success' => true, 'branches' => dailyCategorySetupBranches(strtolower(trim((string)($_SESSION['Role'] ?? ''))) === 'super admin' ? '' : trim((string)($_SESSION['Branch'] ?? ''))), 'categories' => $branch === '' ? array() : dailyCategorySetupCategories($branch)));
    }
    if ($action === 'category_location_qr') {
        $branch = trim((string)($_GET['branch'] ?? ''));
        $location = trim((string)($_GET['location'] ?? ''));
        if ($branch === '' || $location === '' || !dailyCategorySetupAuthorizedBranch($branch)) dailyParameterJson(422, array('success' => false, 'message' => 'Select an authorized branch and location.'));
        $codes = dailyCategorySetupLocationQrCodes($branch, $location);
        if (count($codes) > 1) dailyParameterJson(409, array('success' => false, 'message' => 'This location has inconsistent QR codes. Resolve its existing categories before adding another.'));
        dailyParameterJson(200, array('success' => true, 'qr_code' => $codes ? $codes[0]['qr_code'] : ''));
    }
    if ($action === 'category_edit') {
        $id = (int)($_GET['category_id'] ?? 0);
        $data = $id ? dailyCategorySetupEditData($id) : false;
        if (!$data || !dailyCategorySetupAuthorizedBranch($data['branch'])) dailyParameterJson(404, array('success' => false, 'message' => 'The selected category is unavailable.'));
        dailyParameterJson(200, array('success' => true, 'category' => $data));
    }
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
    if ($action === 'save_category_edit') {
        $id = (int)($_POST['category_id'] ?? 0);
        $data = $id ? dailyCategorySetupEditData($id) : false;
        $name = dailyParameterValue('category');
        $parameters = dailyCategorySetupParameters($_POST['parameters_json'] ?? '');
        if (!$data || !dailyCategorySetupAuthorizedBranch($data['branch']) || $name === '' || strlen($name) > 100 || !is_array($parameters) || empty($parameters)) dailyParameterJson(422, array('success' => false, 'message' => 'Enter a valid category name and at least one parameter.'));
        if (strcasecmp($name, $data['category']) !== 0 && dailyCategorySetupCategoryExists($data['branch'], $data['location'], $name)) dailyParameterJson(422, array('success' => false, 'message' => 'This category already exists at the selected branch and location.'));
        foreach ($parameters as $index => $parameter) {
            $nameValue = dailyCategorySetupValue($parameter['parameter'] ?? '');
            $locationValue = dailyCategorySetupValue($parameter['location'] ?? '');
            $checklist = $parameter['checklist'] ?? false;
            if ($nameValue === '' || strlen($nameValue) > 150 || strlen($locationValue) > 255 || !is_array($checklist) || empty($checklist)) dailyParameterJson(422, array('success' => false, 'message' => 'Every parameter needs a name and checklist item.'));
            foreach ($checklist as $item) {
                if (dailyCategorySetupValue($item['what_to_check'] ?? '') === '' || dailyCategorySetupValue($item['how_to_check'] ?? '') === '') dailyParameterJson(422, array('success' => false, 'message' => 'Complete every checklist item.'));
            }
            $parameters[$index]['parameter'] = $nameValue;
            $parameters[$index]['location'] = $locationValue;
        }
        $data['category'] = $name;
        $saved = dailyCategorySetupSaveEdit($data, $parameters, $actor);
        dailyParameterJson(200, array('success' => true, 'category_id' => $saved, 'message' => 'Category changes saved.'));
    }
    if ($action === 'save_category_configuration') {
        $branch = dailyParameterValue('branch');
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $categoryName = dailyParameterValue('category');
        $categoryLocation = dailyParameterValue('category_location');
        $qrCode = dailyParameterValue('qr_code');
        if ($categoryLocation === '') $categoryLocation = 'Unspecified';
        $parameters = dailyCategorySetupParameters($_POST['parameters_json'] ?? '');
        if ($branch === '' || !dailyCategorySetupAuthorizedBranch($branch) || $parameters === false || empty($parameters)) dailyParameterJson(422, array('success' => false, 'message' => 'Select an authorized branch and add at least one parameter.'));

        if ($categoryId > 0) {
            $category = dailyCategorySetupCategory($categoryId);
            if (!$category || !dailyCategorySetupAuthorizedBranch($category['branch']) || strcasecmp($category['branch'], $branch) !== 0 || !(int)$category['active']) dailyParameterJson(404, array('success' => false, 'message' => 'The selected active category is unavailable.'));
        } else {
            $locationCodes = dailyCategorySetupLocationQrCodes($branch, $categoryLocation);
            if (count($locationCodes) > 1) dailyParameterJson(409, array('success' => false, 'message' => 'This location has inconsistent QR codes.'));
            if ($locationCodes) $qrCode = $locationCodes[0]['qr_code'];
            if ($categoryName === '' || $qrCode === '' || strlen($categoryName) > 100 || strlen($categoryLocation) > 255 || strlen($qrCode) > 64) dailyParameterJson(422, array('success' => false, 'message' => 'Enter a valid category name, location, and manual location QR code.'));
            if (dailyCategorySetupCategoryExists($branch, $categoryLocation, $categoryName)) dailyParameterJson(422, array('success' => false, 'message' => 'This category already exists at the selected branch and location.'));
            $category = array('category_id' => 0, 'category' => $categoryName, 'branch' => $branch, 'location' => $categoryLocation, 'qr_code' => $qrCode);
        }

        foreach ($parameters as $index => $parameter) {
            $name = dailyCategorySetupValue($parameter['parameter'] ?? '');
            $location = dailyCategorySetupValue($parameter['location'] ?? '');
            $checklist = $parameter['checklist'] ?? false;
            if ($name === '' || strlen($name) > 150 || strlen($location) > 255 || !is_array($checklist) || empty($checklist)) dailyParameterJson(422, array('success' => false, 'message' => 'Every parameter needs a name and at least one checklist item.'));
            foreach ($checklist as $item) {
                $what = dailyCategorySetupValue($item['what_to_check'] ?? '');
                $how = dailyCategorySetupValue($item['how_to_check'] ?? '');
                if ($what === '' || $how === '' || strlen($what) > 255) dailyParameterJson(422, array('success' => false, 'message' => 'Every checklist item requires What to Check and How to Check.'));
            }
            $parameters[$index]['parameter'] = $name;
            $parameters[$index]['location'] = $location;
        }
        $qrLocked = false;
        try {
            if (!(int)$category['category_id']) {
                if (!dailyCategorySetupAcquireQrLock()) throw new RuntimeException('Daily Inspection setup is busy. Try again.');
                $qrLocked = true;
            }
            $savedCategoryId = dailyCategorySetupSave($category, $parameters, $actor);
        } finally {
            if ($qrLocked) dailyCategorySetupReleaseQrLock();
        }
        dailyParameterJson(200, array('success' => true, 'category_id' => $savedCategoryId, 'message' => 'Category configuration saved.'));
    }
    if ($action === 'save_parameter') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id < 0) dailyParameterJson(422, array('success' => false, 'message' => 'Invalid parameter ID.'));
        $code = dailyParameterValue('code');
        $parameter = dailyParameterValue('parameter');
        $category = dailyParameterValue('category');
        $branch = dailyParameterValue('branch');
        $location = dailyParameterValue('location');
        $ownership = null;
        if ($id > 0) {
            $ownership = dailyParameterMaintenanceParameterOwnership($id);
            if (!$ownership) dailyParameterJson(404, array('success' => false, 'message' => 'The selected parameter is unavailable.'));
            if (!dailyParameterAuthorizedBranch($ownership['branch'])) dailyParameterJson(403, array('success' => false, 'message' => 'You are not allowed to edit this parameter.'));

            // Parameter ownership comes from its stored category relationship,
            // never from client-submitted category or branch values.
            $category = $ownership['category'];
            $branch = $ownership['branch'];
        }
        if ($code === '' || strlen($code) > 55 || $parameter === '' || ($id === 0 && ($category === '' || $branch === '')) || strlen($parameter) > 150 || strlen($category) > 100 || strlen($branch) > 100 || strlen($location) > 255) dailyParameterJson(422, array('success' => false, 'message' => 'Enter a valid parameter code, parameter, category, branch, and location values.'));
        if (!dailyParameterMaintenanceAcquireCodeLock($code)) dailyParameterJson(503, array('success' => false, 'message' => 'This parameter code is being saved. Try again.'));
        if (dailyParameterMaintenanceCodeExists($code, $id)) {
            dailyParameterMaintenanceReleaseCodeLock($code);
            dailyParameterJson(422, array('success' => false, 'message' => 'This parameter code is already assigned. Enter a different code.'));
        }
        try {
            $savedId = dailyParameterMaintenanceSaveParameter($id, $code, $parameter, $category, $branch, $location, $actor, $ownership);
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
} catch (Throwable $e) {
    error_log('Daily parameter maintenance: ' . $e->getMessage());
    dailyParameterJson($e instanceof RuntimeException ? 422 : 500, array('success' => false, 'message' => $e instanceof RuntimeException ? $e->getMessage() : 'Daily parameter maintenance could not be saved.'));
}
