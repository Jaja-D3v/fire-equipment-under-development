<?php
require_once __DIR__ . '/../backend/authentication/SessionChecker.php';
require_once __DIR__ . '/../backend/model/MonthlyInventoryManagementModel.php';
require_once __DIR__ . '/../vendor/autoload.php';

$role = strtolower(trim((string)($_SESSION['Role'] ?? '')));
$sessionBranch = trim((string)($_SESSION['Branch'] ?? ''));
$categoryId = (int)($_GET['category_id'] ?? 0);
$category = monthlyInventoryCategory($categoryId);
if (!in_array($role, array('admin', 'super admin'), true) || !$category || ($role === 'admin' && ($sessionBranch === '' || strcasecmp($sessionBranch, $category['branch']) !== 0))) {
    http_response_code(403);
    exit('Access denied.');
}

function monthlyInventoryReportText($value)
{
    return trim((string)($value ?? '')) !== '' ? trim((string)$value) : '-';
}
function monthlyInventoryReportDate($value)
{
    return $value ? date('M d, Y', strtotime($value)) : '-';
}
function monthlyInventoryReportPageNumber($pdf)
{
    $pdf->SetFont('helvetica', '', 7);
    $pdf->SetTextColor(80, 80, 80);
    $pdf->SetXY($pdf->getPageWidth() - 42, 291);
    $pdf->Cell(32, 4, 'Page ' . $pdf->getAliasNumPage() . ' of ' . $pdf->getAliasNbPages(), 0, 0, 'R');
    $pdf->SetTextColor(0, 0, 0);
}
function monthlyInventoryReportHeader($pdf, $category, $search, $generatedAt, $companyLogo, $ertLogo)
{
    $pageWidth = $pdf->getPageWidth();
    monthlyInventoryReportPageNumber($pdf);
    if (is_file($companyLogo)) $pdf->Image($companyLogo, 7, 5, 60, 10, '', '', '', false, 300, '', false, false, 0, false, false, false);
    if (is_file($ertLogo)) $pdf->Image($ertLogo, $pageWidth - 19, 5, 14, 14, '', '', '', false, 300, '', false, false, 0, false, false, false);
    $pdf->SetFont('helvetica', 'B', 11);
    $pdf->SetXY(30, 21);
    $pdf->Cell($pageWidth - 60, 6, 'MONTHLY INVENTORY REPORT FOR', 0, 1, 'C');
    $pdf->SetFont('helvetica', 'B', 12);
    $pdf->SetXY(30, 27);
    $pdf->Cell($pageWidth - 60, 6, strtoupper(monthlyInventoryDisplayCategory($category['category'])), 0, 1, 'C');
    $pdf->SetFont('helvetica', 'B', 8);
    $pdf->SetTextColor(70, 70, 70);
    $pdf->SetXY(3, 36);
    $pdf->Cell(95, 5, 'Branch: ' . monthlyInventoryReportText($category['branch']), 0, 0, 'L');
    $pdf->SetXY(98, 36);
    $pdf->Cell(109, 5, 'Generated: ' . $generatedAt, 0, 0, 'R');
    if ($search !== '') {
        $pdf->SetFont('helvetica', '', 7);
        $pdf->SetXY(3, 41);
        $pdf->Cell(204, 3, 'Search Scope: ' . $search, 0, 0, 'L');
    }
    $pdf->SetTextColor(0, 0, 0);
}
function monthlyInventoryReportTableHeader($pdf, $x, $y, $widths)
{
    $labels = array(
        'ITEM CODE',
        'LOCATION',
        'TYPE',
        'CONDITION STATUS',
        'DATE INSTALLED',
        'DATE REPLACED',
        'REMARKS'
    );

    $pdf->SetFont('helvetica', 'B', 7);
    $pdf->SetFillColor(128, 128, 128); // Gray background
    $pdf->SetTextColor(255, 255, 255); // White text
    $pdf->SetDrawColor(0, 0, 0);
    $pdf->SetLineWidth(0.20);

    $currentX = $x;

    foreach ($labels as $index => $label) {
        $pdf->SetXY($currentX, $y);
        $pdf->MultiCell(
            $widths[$index],
            7,
            $label,
            1,
            'C',
            true,
            0,
            $currentX,
            $y,
            true,
            0,
            false,
            true,
            7,
            'M',
            true
        );

        $currentX += $widths[$index];
    }

    // Restore default text color for table contents.
    $pdf->SetTextColor(0, 0, 0);

    return $y + 7;
}
function monthlyInventoryReportRow($pdf, $x, $y, $widths, $item, $shade)
{
    $values = array(monthlyInventoryReportText($item['code']), monthlyInventoryReportText($item['location']), monthlyInventoryReportText($item['type']), monthlyInventoryReportText($item['condition_status']), monthlyInventoryReportDate($item['date_installed']), monthlyInventoryReportDate($item['date_replaced']), monthlyInventoryReportText($item['remarks']));
    $pdf->SetFont('helvetica', '', 7);
    $height = 8;
    foreach ($values as $index => $value) $height = max($height, $pdf->getStringHeight($widths[$index] - 2, $value, false, true, '', 1));
    $height = min(34, max(8, $height + 2));
    $currentX = $x;
    $pdf->SetFillColor($shade ? 247 : 255, $shade ? 247 : 255, $shade ? 247 : 255);
    $pdf->SetDrawColor(0, 0, 0);
    foreach ($values as $index => $value) {
        $pdf->SetXY($currentX, $y);
        $pdf->MultiCell($widths[$index], $height, $value, 1, $index === 6 ? 'L' : 'C', true, 0, $currentX, $y, true, 0, false, true, $height, 'M', true);
        $currentX += $widths[$index];
    }
    return $height;
}

$search = trim((string)($_GET['search'] ?? ''));
$items = monthlyInventoryReportItems($categoryId, $search);
$pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
$pdf->SetCreator('IMS Safety Management System');
$pdf->SetAuthor('KanePackage Philippine Inc.');
$pdf->SetTitle('Monthly Inventory Report');
$pdf->SetSubject('Monthly Inventory Report');
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);
$pdf->SetMargins(3, 8, 3);
$pdf->SetAutoPageBreak(false, 8);
$pdf->AddPage('P', 'A4');
$companyLogo = __DIR__ . '/../assets/img/KPPI-LOGO.webp';
$ertLogo = __DIR__ . '/../assets/img/ERT-LOGO.webp';
$manilaNow = new DateTime('now', new DateTimeZone('Asia/Manila'));
$generatedAt = $manilaNow->format('F j, Y | h:i A');
$widths = array(25, 37, 25, 26, 23, 23, 45);
$tableX = 3;
$tableY = 47;
monthlyInventoryReportHeader($pdf, $category, $search, $generatedAt, $companyLogo, $ertLogo);
$dataY = monthlyInventoryReportTableHeader($pdf, $tableX, $tableY, $widths);
$shade = false;
if (!$items) {
    $pdf->SetFont('helvetica', '', 7);
    $pdf->SetXY($tableX, $dataY);
    $pdf->Cell(array_sum($widths), 8, 'No active inventory records match the selected category and search scope.', 1, 1, 'C');
}
foreach ($items as $item) {
    $values = array(monthlyInventoryReportText($item['code']), monthlyInventoryReportText($item['location']), monthlyInventoryReportText($item['type']), monthlyInventoryReportText($item['condition_status']), monthlyInventoryReportDate($item['date_installed']), monthlyInventoryReportDate($item['date_replaced']), monthlyInventoryReportText($item['remarks']));
    $neededHeight = 8;
    $pdf->SetFont('helvetica', '', 7);
    foreach ($values as $index => $value) $neededHeight = max($neededHeight, $pdf->getStringHeight($widths[$index] - 2, $value, false, true, '', 1) + 2);
    $neededHeight = min(34, $neededHeight);
    if ($dataY + $neededHeight > 286) {
        $pdf->AddPage('P', 'A4');
        monthlyInventoryReportPageNumber($pdf);
        $dataY = monthlyInventoryReportTableHeader($pdf, $tableX, 7, $widths);
    }
    $dataY += monthlyInventoryReportRow($pdf, $tableX, $dataY, $widths, $item, $shade);
    $shade = !$shade;
}
$filenameBranch = trim(preg_replace('/[^A-Za-z0-9_-]+/', '_', $category['branch']), '_');
$pdf->Output('Monthly_Inventory_Report_' . ($filenameBranch ?: 'Report') . '.pdf', 'I');
