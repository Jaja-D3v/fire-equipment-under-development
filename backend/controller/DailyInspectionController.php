<?php
require_once __DIR__ . '/../authentication/SessionChecker.php';
require_once __DIR__ . '/../model/DailyInspectionModel.php';
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'getReview') {
    $role = strtolower(trim((string)($_SESSION['Role'] ?? '')));
    $transactionId = (int)($_GET['transaction_id'] ?? 0);
    if (!in_array($role, array('admin', 'inspector', 'super admin'), true) || $transactionId <= 0) {
        http_response_code(403);
        echo json_encode(array('success' => false, 'message' => 'Access denied.'));
        exit;
    }
    $inspection = dailyInspectionReview($transactionId, $role, trim((string)($_SESSION['Branch'] ?? '')));
    if (!$inspection) {
        http_response_code(404);
        echo json_encode(array('success' => false, 'message' => 'Daily Inspection not found or unavailable.'));
        exit;
    }
    echo json_encode(array('success' => true, 'inspection' => $inspection, 'can_evaluate' => in_array($role, array('admin', 'super admin'), true)));
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'getGroupReview') {
    $role = strtolower(trim((string)($_SESSION['Role'] ?? '')));
    $category = trim((string)($_GET['category'] ?? ''));
    $branch = trim((string)($_GET['branch'] ?? ''));
    $inspectionDate = trim((string)($_GET['inspection_date'] ?? ''));
    $status = strtolower(trim((string)($_GET['status'] ?? 'pending')));
    if (!in_array($role, array('admin', 'inspector', 'super admin'), true) || $category === '' || $branch === '' || $inspectionDate === '') {
        http_response_code(403);
        echo json_encode(array('success' => false, 'message' => 'Access denied.'));
        exit;
    }
    $inspection = dailyInspectionGroupReview($category, $branch, $inspectionDate, $status, $role, trim((string)($_SESSION['Branch'] ?? '')));
    if (!$inspection) {
        http_response_code(404);
        echo json_encode(array('success' => false, 'message' => 'Pending Daily Inspection submissions were not found or are unavailable.'));
        exit;
    }
    echo json_encode(array('success' => true, 'inspection' => $inspection, 'can_evaluate' => in_array($role, array('admin', 'super admin'), true)));
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'evaluate') {
    $role = strtolower(trim((string)($_SESSION['Role'] ?? '')));
    if (!in_array($role, array('admin', 'super admin'), true)) {
        http_response_code(403);
        echo json_encode(array('success' => false, 'message' => 'You are not allowed to evaluate Daily Inspections.'));
        exit;
    }
    try {
        $result = dailyInspectionEvaluate(
            (int)($_POST['transaction_id'] ?? 0),
            (string)($_POST['decision'] ?? ''),
            trim((string)($_SESSION['EmployeeName'] ?? '')),
            (string)($_POST['rejection_reason'] ?? ''),
            $role,
            trim((string)($_SESSION['Branch'] ?? ''))
        );
        echo json_encode(array('success' => true, 'result' => $result));
    } catch (Throwable $error) {
        http_response_code(422);
        echo json_encode(array('success' => false, 'message' => $error->getMessage()));
    }
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'evaluateGroup') {
    $role = strtolower(trim((string)($_SESSION['Role'] ?? '')));
    if (!in_array($role, array('admin', 'super admin'), true)) {
        http_response_code(403);
        echo json_encode(array('success' => false, 'message' => 'You are not allowed to evaluate Daily Inspections.'));
        exit;
    }
    try {
        $result = dailyInspectionEvaluateGroup(
            (string)($_POST['category'] ?? ''),
            (string)($_POST['branch'] ?? ''),
            (string)($_POST['inspection_date'] ?? ''),
            (string)($_POST['decision'] ?? ''),
            trim((string)($_SESSION['EmployeeName'] ?? '')),
            (string)($_POST['rejection_reason'] ?? ''),
            $role,
            trim((string)($_SESSION['Branch'] ?? ''))
        );
        echo json_encode(array('success' => true, 'result' => $result));
    } catch (Throwable $error) {
        http_response_code(422);
        echo json_encode(array('success' => false, 'message' => $error->getMessage()));
    }
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(array('success' => false, 'message' => 'Method not allowed.'));
    exit;
}
$role = strtolower(trim((string)($_SESSION['Role'] ?? '')));
if (!in_array($role, array('inspector', 'admin', 'super admin'), true)) {
    http_response_code(403);
    echo json_encode(array('success' => false, 'message' => 'You are not allowed to submit Daily Inspections.'));
    exit;
}
$branch = trim((string)($_POST['branch'] ?? ''));
$location = trim((string)($_POST['location'] ?? ''));
$code = trim((string)($_POST['code'] ?? ''));
$answers = json_decode((string)($_POST['answers_json'] ?? ''), true);
if ($role === 'inspector') $branch = trim((string)($_SESSION['Branch'] ?? ''));
if ($branch === '' || $location === '' || $code === '' || !is_array($answers)) {
    http_response_code(422);
    echo json_encode(array('success' => false, 'message' => 'Invalid Daily Inspection submission.'));
    exit;
}
if ($role !== 'super admin' && strcasecmp($branch, trim((string)($_SESSION['Branch'] ?? ''))) !== 0) {
    http_response_code(403);
    echo json_encode(array('success' => false, 'message' => 'This branch is not authorized.'));
    exit;
}
try {
    $saved = dailyInspectionSubmit($branch, $location, $code, $answers, trim((string)($_SESSION['EmployeeName'] ?? '')));
    echo json_encode(array('success' => true, 'message' => 'Daily Inspection submitted successfully.', 'saved' => $saved));
} catch (mysqli_sql_exception $error) {
    http_response_code(422);
    echo json_encode(array('success' => false, 'message' => $error->getCode() === 1062 ? 'This Daily Inspection has already been submitted today.' : 'Daily Inspection could not be saved.'));
} catch (Throwable $error) {
    http_response_code(422);
    echo json_encode(array('success' => false, 'message' => $error->getMessage()));
}
