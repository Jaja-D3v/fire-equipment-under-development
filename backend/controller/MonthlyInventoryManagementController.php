<?php
require_once __DIR__ . '/../authentication/SessionChecker.php';
require_once __DIR__ . '/../model/MonthlyInventoryManagementModel.php';
function monthlyInventoryJson($s, $p)
{
    http_response_code($s);
    header('Content-Type: application/json');
    echo json_encode($p);
    exit;
}
function monthlyInventoryValue($k)
{
    return trim((string)($_POST[$k] ?? ''));
}
function monthlyInventoryDate($v)
{
    if ($v === '') return null;
    $d = DateTime::createFromFormat('!Y-m-d', $v);
    return $d && $d->format('Y-m-d') === $v ? $v : false;
}
$monthlyInventoryRole = strtolower(trim((string)($_SESSION['Role'] ?? '')));
$monthlyInventoryBranch = trim((string)($_SESSION['Branch'] ?? ''));
if (!in_array($monthlyInventoryRole, array('admin', 'super admin'), true)) monthlyInventoryJson(403, array('success' => false, 'message' => 'Admin or Super Admin permission is required.'));
function monthlyInventoryCategoryAuthorized($category)
{
    global $monthlyInventoryRole, $monthlyInventoryBranch;
    return $category && ($monthlyInventoryRole === 'super admin' || ($monthlyInventoryRole === 'admin' && $monthlyInventoryBranch !== '' && strcasecmp($monthlyInventoryBranch, $category['branch']) === 0));
}
function monthlyInventoryValidateCategory($id, $includeArchived = false)
{
    $c = monthlyInventoryCategory($id, $includeArchived);
    if (!$c || !monthlyInventoryCategoryAuthorized($c)) monthlyInventoryJson(404, array('success' => false, 'message' => 'The selected inventory category is unavailable.'));
    return $c;
}
try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $a = trim((string)($_GET['action'] ?? ''));
        $scope = $monthlyInventoryRole === 'super admin' ? '' : $monthlyInventoryBranch;
        if ($a === 'categories') {
            $categories = array_map('monthlyInventoryWithDisplayLabel', monthlyInventoryCategories($scope));
            monthlyInventoryJson(200, array('success' => true, 'categories' => $categories));
        }
        if ($a === 'items') {
            $id = (int)($_GET['category_id'] ?? 0);
            $c = monthlyInventoryValidateCategory($id);
            $page = max(1, (int)($_GET['page'] ?? 1));
            $data = monthlyInventoryItemsPage($id, trim((string)($_GET['search'] ?? '')), $page, 10);
            monthlyInventoryJson(200, array('success' => true, 'category' => monthlyInventoryWithDisplayLabel($c)) + $data);
        }
        if ($a === 'archived_items') {
            $id = (int)($_GET['category_id'] ?? 0);
            $c = monthlyInventoryValidateCategory($id);
            $data = monthlyInventoryArchivedItemsPage($id, trim((string)($_GET['search'] ?? '')), max(1, (int)($_GET['page'] ?? 1)), 10);
            monthlyInventoryJson(200, array('success' => true, 'category' => monthlyInventoryWithDisplayLabel($c)) + $data);
        }
        monthlyInventoryJson(400, array('success' => false, 'message' => 'Invalid monthly inventory request.'));
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') monthlyInventoryJson(405, array('success' => false, 'message' => 'Unsupported request method.'));
    $a = monthlyInventoryValue('action');
    $actor = trim((string)($_SESSION['EmployeeName'] ?? $_SESSION['id'] ?? 'System'));
    if ($a === 'save_category') {
        $id = (int)($_POST['id'] ?? 0);
        $name = monthlyInventoryValue('category');
        $branch = monthlyInventoryValue('branch');
        if ($name === '' || $branch === '' || strlen($name) > 255 || strlen($branch) > 100) monthlyInventoryJson(422, array('success' => false, 'message' => 'Enter a valid category and branch.'));
        if ($monthlyInventoryRole === 'admin') {
            $branch = $monthlyInventoryBranch;
            if ($branch === '') monthlyInventoryJson(403, array('success' => false, 'message' => 'Your account has no assigned branch.'));
        }
        if ($id > 0) monthlyInventoryValidateCategory($id);
        if (monthlyInventoryCategoryExists($name, $branch, $id)) monthlyInventoryJson(422, array('success' => false, 'message' => 'This Category + Branch combination already exists.'));
        monthlyInventorySaveCategory($id, $name, $branch);
        monthlyInventoryJson(200, array('success' => true, 'message' => $id ? 'Inventory category updated.' : 'Inventory category added.'));
    }
    if ($a === 'save_item') {
        $id = (int)($_POST['id'] ?? 0);
        $category = (int)($_POST['category_id'] ?? 0);
        $code = monthlyInventoryValue('code');
        $location = monthlyInventoryValue('location');
        $remarks = monthlyInventoryValue('remarks');
        $type = monthlyInventoryValue('type');
        $status = monthlyInventoryValue('condition_status');
        $replaced = monthlyInventoryDate(monthlyInventoryValue('date_replaced'));
        $installed = monthlyInventoryDate(monthlyInventoryValue('date_installed'));
        if ($category <= 0 || $code === '' || $location === '' || $status === '' || strlen($code) > 100 || strlen($location) > 255 || strlen($type) > 100 || strlen($status) > 50 || $replaced === false || $installed === false) monthlyInventoryJson(422, array('success' => false, 'message' => 'Complete required fields and enter valid dates.'));
        monthlyInventoryValidateCategory($category);
        if ($id > 0) {
            $item = monthlyInventoryItem($id);
            if (!$item || (int)$item['category_id'] !== $category) monthlyInventoryJson(404, array('success' => false, 'message' => 'Inventory item unavailable.'));
        }
        if (!monthlyInventoryAcquireCodeLock($category, $code)) monthlyInventoryJson(503, array('success' => false, 'message' => 'This item code is being saved. Try again.'));
        try {
            if (monthlyInventoryCodeExists($category, $code, $id)) monthlyInventoryJson(422, array('success' => false, 'message' => 'This item code already exists in the selected category.'));
            monthlyInventorySave($id, $category, $code, $location, $remarks === '' ? null : $remarks, $type, $replaced, $installed, $status);
        } finally {
            monthlyInventoryReleaseCodeLock($category, $code);
        }
        monthlyInventoryJson(200, array('success' => true, 'message' => $id ? 'Inventory item updated.' : 'Inventory item added.'));
    }
    if ($a === 'archive_item') {
        $id = (int)($_POST['id'] ?? 0);
        $category = (int)($_POST['category_id'] ?? 0);
        monthlyInventoryValidateCategory($category);
        if (!$id) monthlyInventoryJson(422, array('success' => false, 'message' => 'Inventory item unavailable.'));
        monthlyInventoryArchiveItem($id, $category, $actor);
        monthlyInventoryJson(200, array('success' => true, 'message' => 'Inventory item archived.'));
    }
    if ($a === 'restore_item') {
        $archiveId = (int)($_POST['archive_id'] ?? 0);
        $category = (int)($_POST['category_id'] ?? 0);
        monthlyInventoryValidateCategory($category);
        monthlyInventoryRestoreItem($archiveId, $category, $actor);
        monthlyInventoryJson(200, array('success' => true, 'message' => 'Inventory item restored.'));
    }
    monthlyInventoryJson(400, array('success' => false, 'message' => 'Invalid monthly inventory action.'));
} catch (RuntimeException $e) {
    monthlyInventoryJson(422, array('success' => false, 'message' => $e->getMessage()));
} catch (mysqli_sql_exception $e) {
    error_log('Monthly inventory: ' . $e->getMessage());
    monthlyInventoryJson((int)$e->getCode() === 1451 ? 409 : 500, array('success' => false, 'message' => (int)$e->getCode() === 1451 ? 'This record is protected by related history.' : 'Monthly inventory request could not be completed.'));
}
