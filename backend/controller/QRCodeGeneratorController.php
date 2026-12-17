<?php

require_once __DIR__ . '/../model/QRCodeGeneratorModel.php';
require_once __DIR__ . '/../config/qr-equipment.php';


function getAllFireExtinguishersCode()
{
    $role = strtolower(trim($_SESSION['Role'] ?? ''));
    $sessionBranch = trim($_SESSION['Branch'] ?? '');

    // ADMIN
    if (in_array($role, ['admin', 'super admin'], true)) {

        // If branch is selected from dropdown, use it
        if (
            isset($_GET['branch']) &&
            trim($_GET['branch']) !== ''
        ) {
            $selectedBranch = trim($_GET['branch']);
        } else {
            // Admin keeps its assigned branch; Super Admin starts with every branch.
            $selectedBranch = $role === 'super admin' ? 'all' : $sessionBranch;
        }

        // If Admin has no assigned branch
        if ($selectedBranch === '') {
            $selectedBranch = 'all';
        }

        return getExtinguisher($selectedBranch);
    }

    // INSPECTOR
    if ($role === 'inspector') {

        if (empty($sessionBranch)) {
            return false;
        }
        return getExtinguisher($sessionBranch);
    }


    return false;
}


function getFireExtinguisherQRDetails($code, $branch = null)
{
    return getFireExtinguisherDetailsByCode($code, $branch);
}

function getAuthorizedQRPrintBranch($requestedBranch)
{
    $role = strtolower(trim($_SESSION['Role'] ?? ''));
    $sessionBranch = trim($_SESSION['Branch'] ?? '');

    if ($role === 'inspector') {
        return $sessionBranch !== '' ? $sessionBranch : false;
    }
    if (!in_array($role, ['admin', 'super admin'], true)) {
        return false;
    }

    $branch = trim((string) $requestedBranch);
    if ($branch === '') {
        if ($role === 'super admin') {
            $branch = 'all';
        } else {
            $branch = $sessionBranch !== '' ? $sessionBranch : 'all';
        }
    }
    if (strcasecmp($branch, 'all') === 0) {
        return 'all';
    }

    $branches = getBranches();
    if (!$branches) {
        return false;
    }
    while ($row = $branches->fetch_assoc()) {
        if (strcasecmp(trim($row['branch']), $branch) === 0) {
            return trim($row['branch']);
        }
    }
    return false;
}

function getAllBranches()
{
    return getBranches();
}

function getQRMonthlyCategoryEquipmentId($categoryId)
{
    return 'monthly_inventory_category_' . (int)$categoryId;
}

function getQRMonthlyCategoryId($equipment)
{
    if (!is_string($equipment) || !preg_match('/^monthly_inventory_category_([1-9][0-9]*)$/', $equipment, $matches)) return 0;
    return (int)$matches[1];
}

// Dynamic sources are configuration templates, not selectable equipment options.
function getQRStaticEquipmentRegistry()
{
    $registry = getQREquipmentRegistry();
    foreach ($registry as $equipmentId => $definition) {
        if (!empty($definition['dynamic_category_source'])) unset($registry[$equipmentId]);
    }
    return $registry;
}

// Add each active Monthly Inventory category as a direct Equipment dropdown option.
function getQRMonthlyCategoryDefinitions($branch = '')
{
    $definitions = array();
    $source = getQREquipmentDefinition('monthly_inventory');
    if ($source === false || empty($source['dynamic_category_source'])) return $definitions;
    $categoriesFunction = $source['categories_function'];
    $categories = $categoriesFunction($branch);
    if (!$categories) return $definitions;
    while ($category = $categories->fetch_assoc()) {
        $categoryId = (int)$category['id'];
        $definition = $source;
        unset($definition['dynamic_category_source'], $definition['categories_function']);
        $definition['label'] = $category['category'];
        $definition['pdf_title'] = $category['category'] . ' QR Codes';
        $definition['pdf_filename'] = 'monthly-inventory-category-' . $categoryId . '-qr.pdf';
        $definition['monthly_category_id'] = $categoryId;
        $definitions[getQRMonthlyCategoryEquipmentId($categoryId)] = $definition;
    }
    return $definitions;
}

function getQRResolvedEquipmentDefinition($equipment)
{
    $definition = getQREquipmentDefinition($equipment);
    if ($definition !== false && empty($definition['dynamic_category_source'])) return $definition;
    $categoryId = getQRMonthlyCategoryId($equipment);
    if (!$categoryId) return false;
    $category = getMonthlyInventoryQRCategory($categoryId);
    if (!$category) return false;
    $definitions = getQRMonthlyCategoryDefinitions($category['branch']);
    return $definitions[$equipment] ?? false;
}

function getQRPageData()
{
    $role = strtolower(trim($_SESSION['Role'] ?? ''));
    $sessionBranch = trim($_SESSION['Branch'] ?? '');
    $categoryScope = $role === 'super admin' ? '' : $sessionBranch;
    $registry = array_merge(getQRStaticEquipmentRegistry(), getQRMonthlyCategoryDefinitions($categoryScope));
    $defaultEquipment = getDefaultQREquipmentId();
    $requestedEquipment = $_GET['equipment'] ?? $defaultEquipment;
    $equipment = is_string($requestedEquipment) ? trim($requestedEquipment) : '';
    if (!isset($registry[$equipment])) $equipment = $defaultEquipment;
    $definition = $registry[$equipment];
    $branchFunction = $definition['branches_function'];
    $branchResult = $branchFunction();
    $available = [];
    if ($branchResult) while ($row = $branchResult->fetch_assoc()) $available[] = trim($row['branch']);
    $defaultBranch = $role === 'super admin' ? 'all' : $sessionBranch;
    $requested = trim((string)($_GET['branch'] ?? $defaultBranch));
    if ($role === 'super admin' && $requested === '') $requested = 'all';
    if ($requested === '') $requested = 'none';
    $valid = $requested === 'all' || in_array($requested, $available, true);
    if (!$valid) {
        if ($role === 'super admin') {
            $requested = 'all';
        } else {
            $requested = in_array($sessionBranch, $available, true) ? $sessionBranch : 'none';
        }
    }
    $result = false;
    if ($requested !== 'none') {
        $listFunction = $definition['list_function'];
        $monthlyCategoryId = (int)($definition['monthly_category_id'] ?? 0);
        $queryResult = $monthlyCategoryId > 0
            ? $listFunction($monthlyCategoryId, $requested)
            : $listFunction($requested);
        if ($queryResult) {
            $result = [];
            while ($row = $queryResult->fetch_assoc()) {
                $row['code'] = (string)($row['code'] ?? '');
                $row['branch'] = (string)($row['branch'] ?? '');
                $row['location'] = (string)($row['location'] ?? '');
                $row['equipment_type'] = (string)($row['equipment_type'] ?? $definition['label']);
                $result[] = $row;
            }
        }
    }
    return [$equipment, $definition, $requested, $available, $result, $registry];
}

function isQRBranchAllowed($equipment, $branch, $pageBranch)
{
    if (!in_array(strtolower(trim($_SESSION['Role'] ?? '')), ['admin', 'super admin'], true)) return false;
    $definition = getQRResolvedEquipmentDefinition($equipment);
    if ($definition === false) return false;
    $branch = trim((string)$branch);
    $pageBranch = trim((string)$pageBranch);
    if ($branch === '' || $pageBranch === 'none') return false;
    if ($pageBranch !== 'all' && strcasecmp($branch, $pageBranch) !== 0) return false;
    $branchFunction = $definition['branches_function'];
    $branches = $branchFunction();
    if (!$branches) return false;
    while ($row = $branches->fetch_assoc()) {
        if (strcasecmp(trim($row['branch']), $branch) === 0) return true;
    }
    return false;
}

function getQRRecordByCodeAndBranch($equipment, $code, $branch, $itemId = 0)
{
    $definition = getQRResolvedEquipmentDefinition($equipment);
    if ($definition === false) return false;
    $lookupFunction = $definition['lookup_function'];
    $monthlyCategoryId = (int)($definition['monthly_category_id'] ?? 0);
    $record = $monthlyCategoryId > 0
        ? $lookupFunction($monthlyCategoryId, $code, $branch, $itemId)
        : $lookupFunction($code, $branch);
    if (is_array($record) && empty($record['ambiguous'])) {
        $record['equipment_type'] = (string)($record['equipment_type'] ?? $definition['label']);
    }
    return $record;
}

function getQRRecordBySelection($equipment, $code, $branch, $location = '', $itemId = 0)
{
    if ($equipment === 'daily_inspection_parameter' && trim($location) !== '') {
        return getDailyInspectionQRRecordByLocation($code, $branch, $location);
    }
    return getQRRecordByCodeAndBranch($equipment, $code, $branch, $itemId);
}
