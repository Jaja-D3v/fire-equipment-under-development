<?php
require_once __DIR__ . '/../authentication/SessionChecker.php';
require_once __DIR__ . '/../model/MonthlyInventoryManagementModel.php';
$role = strtolower(trim((string)($_SESSION['Role'] ?? '')));
$branch = trim((string)($_SESSION['Branch'] ?? ''));
$id = (int)($_GET['category_id'] ?? 0);
$category = monthlyInventoryCategory($id);
if (!in_array($role, array('admin', 'super admin'), true) || !$category || ($role === 'admin' && ($branch === '' || strcasecmp($branch, $category['branch']) !== 0))) {
    http_response_code(403);
    exit('Access denied.');
}
header('Location: ../../helpers/monthly-inventory-report.php?' . http_build_query(array('category_id' => $id, 'search' => trim((string)($_GET['search'] ?? '')))));
exit;
