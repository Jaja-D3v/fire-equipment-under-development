<?php

require_once __DIR__ . '/../authentication/SessionChecker.php';
require_once __DIR__ . '/../model/DailyReportsModel.php';

function dailyReportsPdfError($status, $message)
{
    http_response_code($status);
    header('Content-Type: text/plain; charset=utf-8');
    exit($message);
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') dailyReportsPdfError(405, 'Only GET requests are supported.');
    $role = strtolower(trim((string)($_SESSION['Role'] ?? '')));
    if (!in_array($role, array('admin', 'super admin', 'inspector'), true)) dailyReportsPdfError(403, 'You are not authorized to view Daily Inspection reports.');

    $categoryId = (int)($_GET['category_id'] ?? 0);
    $month = (string)($_GET['month'] ?? '');
    if ($categoryId <= 0 || !preg_match('/^\d{4}-\d{2}$/', $month)) dailyReportsPdfError(422, 'Choose a valid Daily Inspection category and reporting month.');

    $authorizedBranch = $role === 'super admin' ? '' : trim((string)($_SESSION['Branch'] ?? ''));
    $form = dailyReportsForm($categoryId, $authorizedBranch);
    if (!$form) dailyReportsPdfError(404, 'The selected Daily Inspection form is not available for your branch.');

    $report = dailyReportsMonthlyChecklist($form, $month);
    require_once __DIR__ . '/../../helpers/generate-daily-inspection-checklist-report.php';
    $pdf = generateDailyInspectionChecklistReportPdf($report);
    $fileCategory = preg_replace('/[^A-Za-z0-9_-]+/', '_', $report['category']);
    $filename = 'Monthly_Inspection_Checksheet_' . trim($fileCategory, '_') . '_' . $month . '.pdf';
    header('Content-Type: application/pdf');
    header('Content-Length: ' . strlen($pdf));
    header('Content-Disposition: inline; filename="' . $filename . '"');
    header('Cache-Control: private, no-store');
    echo $pdf;
} catch (Throwable $error) {
    error_log('Daily Inspection checklist PDF: ' . $error->getMessage());
    dailyReportsPdfError(500, 'Unable to generate the Monthly Inspection Checksheet PDF.');
}
