<?php
require_once __DIR__ . '/../backend/controller/QRCodeGeneratorController.php';
require_once __DIR__ . '/../backend/controller/ActivityLogController.php';
require_once __DIR__ . '/../backend/authentication/SessionChecker.php';
require_once __DIR__ . '/../vendor/autoload.php';

$items = [];
$printedCodes = [];
$printedBranches = [];

$equipment = trim((string)($_GET['equipment'] ?? ''));
$equipmentDefinition = getQRResolvedEquipmentDefinition($equipment);
if ($equipmentDefinition === false) {
    http_response_code(400);
    exit('Invalid QR equipment type.');
}

$rawItems = json_decode((string)($_GET['items'] ?? ''), true);
if (is_array($rawItems)) {
    foreach ($rawItems as $item) {
        if (!is_array($item)) continue;
        $code = trim((string)($item['code'] ?? ''));
        $itemBranch = trim((string)($item['branch'] ?? ''));
        $itemLocation = trim((string)($item['location'] ?? ''));
        $itemId = (int)($item['item_id'] ?? 0);
        if ($code !== '') $items[] = array('code' => $code, 'branch' => $itemBranch, 'location' => $itemLocation, 'item_id' => $itemId);
    }
} elseif (isset($_GET['codes']) && trim((string)$_GET['codes']) !== '') {
    // Backward compatibility for existing links that use the old comma-separated value.
    foreach (explode(',', (string)$_GET['codes']) as $code) {
        $code = trim($code);
        if ($code !== '') $items[] = array('code' => $code, 'branch' => '', 'location' => '');
    }
}

if (empty($items)) {
    die('No QR codes selected.');
}

$pageBranch = trim((string)($_GET['branch'] ?? ''));
if ($pageBranch === '') $pageBranch = 'all';
if ($pageBranch === 'none') {
    http_response_code(403);
    die('You are not authorized to print QR codes for this branch.');
}


/*  TCPDF */

$pdf = new TCPDF(
    'L',              // Landscape
    'mm',              // Unit
    [64, 36],         // Page size: 64mm x 36mm
    true,
    'UTF-8',
    false
);


$pdf->SetCreator('Fire Extinguisher Management System');
$pdf->SetAuthor('Fire Extinguisher Management System');
$pdf->SetTitle($equipmentDefinition['pdf_title']);

$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);

$pdf->SetMargins(0, 0, 0);
$pdf->SetAutoPageBreak(false, 0);



foreach ($items as $item) {
    $code = $item['code'];
    $recordBranch = $item['branch'] !== '' ? $item['branch'] : $pageBranch;
    if ($recordBranch === 'all' || !isQRBranchAllowed($equipment, $recordBranch, $pageBranch)) {
        continue;
    }

    $details = getQRRecordBySelection($equipment, $code, $recordBranch, $item['location'], $item['item_id'] ?? 0);

    if (!$details || !empty($details['ambiguous'])) {
        continue;
    }

    $printedCodes[] = $details['code'];

    // Existing modules still use their original code when Monthly values are absent.
    $qrPayload = trim((string)($details['qr_payload'] ?? ''));
    if ($qrPayload === '') $qrPayload = $code;
    $displayCode = trim((string)($details['display_code'] ?? ''));
    if ($displayCode === '') $displayCode = trim((string)($details['code'] ?? ''));
    if ($displayCode === '') $displayCode = $code;

    if (!empty($details['branch'])) {
        $printedBranches[] = trim($details['branch']);
    }

    $pdf->AddPage();

    // Label border
    $pdf->SetLineWidth(0.5);
    $pdf->SetDrawColor(0, 0, 0);
    $pdf->Rect(1, 1, 62, 34);

    // QR code - left side
    $pdf->write2DBarcode(
        $qrPayload,
        'QRCODE',
        3,
        8,
        20,
        20,
        [
            'border' => false,
            'padding' => 0,
            'fgcolor' => [0, 0, 0],
            'bgcolor' => [255, 255, 255],
        ],
        'N'
    );

    // Right-side information
    $x = 25;
    $width = 27;
    $DatafontSize = 9.9;
    $LabelfontSize = 9.9;

    // Title
    // $pdf->SetXY(3, 2);
    // $pdf->SetFont('helvetica', 'B', 8);
    // $pdf->Cell($width, 4, 'Fire Extinguisher', 0, 1, 'L');

    // Scan instruction
    // $pdf->SetXY(3, 5.3);
    // $pdf->SetFont('helvetica', '', 7);
    // $pdf->Cell($width, 4, 'SCAN QR CODE', 0, 1, 'L');

    // Extinguisher code and caption
    $pdf->SetXY(6, 28.5);
    $pdf->SetFont('helvetica', 'B', $DatafontSize);
    $pdf->Cell($width, 3, $displayCode, 0, 1, 'L');

    $pdf->SetXY(3, 6.5);
    $pdf->SetFont('helvetica', 'B', $LabelfontSize);
    // $pdf->Cell($width, 3, 'Extinguisher Code', 0, 1, 'L');

    // Branch and caption
    $pdf->SetXY($x + 15, 6.7);
    $pdf->SetFont('helvetica', 'B', $DatafontSize);
    $pdf->Cell($width, 3, $details['branch'] ?? 'N/A', 0, 1, 'L');

    $pdf->SetXY($x, 6.7);
    $pdf->SetFont('helvetica', 'B', $LabelfontSize);
    $pdf->Cell($width, 3, 'Branch:', 0, 1, 'L');

    // Location and caption
    $pdf->SetXY($x, 15);
    $pdf->SetFont('helvetica', 'B', 9);
    $pdf->MultiCell(
        $width + 6,
        3,
        $details['location'] ?? 'N/A',
        0,
        'L'
    );

    $pdf->SetXY($x, 11);
    $pdf->SetFont('helvetica', 'B', $LabelfontSize);
    $pdf->Cell($width, 3, 'Location:', 0, 1, 'L');

    // Company logo
    $logoPath = __DIR__ . '/../assets/img/KPPI-LOGO.webp';

    if (file_exists($logoPath)) {

        $image = imagecreatefromwebp($logoPath);

        // Convert to grayscale
        imagefilter($image, IMG_FILTER_GRAYSCALE);

        // Save temporary grayscale image
        $tempLogo = sys_get_temp_dir() . '/kppi-logo-bw.png';
        imagepng($image, $tempLogo);

        imagedestroy($image);

        $pdf->Image(
            $tempLogo,
            3,
            1.3,
            27.5,
            5,
            'PNG'
        );
    }

    // CMS LOGO
    $logoPath = __DIR__ . '/../assets/img/CMS-LOGO-GRAY.png';

    if (file_exists($logoPath)) {

       
        $pdf->Image(
            $logoPath,
            47.5,
            1.6,
            14,
            4.4,
            'png'
        );
    }

    // Type - bottom left
    // $pdf->SetXY($x, 25.9);
    // $pdf->SetFont('helvetica', 'B', $DatafontSize);
    // $pdf->Cell(10, 3, $details['type'] ?? 'N/A', 0, 0, 'L');

    $pdf->SetXY($x + 9, 32);
    $pdf->SetFont('helvetica', 'I', 6);
    $pdf->Cell(10, 2, 'SYSTEMS MANAGEMENT', 0, 0, 'L');

    // Class - bottom right
    // $pdf->SetXY($x + 20, 2.5);
    // $pdf->SetFont('helvetica', 'B', $DatafontSize);
    // $pdf->Cell(12, 3, $details['class'] ?? 'N/A', 0, 0, 'L');

    // $pdf->SetXY($x + 20, 6.5);
    // $pdf->SetFont('helvetica', '', $LabelfontSize);
    // $pdf->Cell(12, 2, 'Class', 0, 0, 'L');
}

if (empty($printedCodes)) {
    http_response_code(404);
    exit('No authorized ' . strtolower($equipmentDefinition['label']) . ' QR codes found.');
}

$pdfContent = $pdf->Output('', 'S');
$printedCodes = array_values(array_unique($printedCodes));
$printedBranches = array_values(array_unique($printedBranches));
$printedBranchLabel = count($printedBranches) === 1
    ? $printedBranches[0]
    : 'All Branches';
$activityDescription = 'Printed ' . $equipmentDefinition['label'] . ' QR codes; Branch: '
    . $printedBranchLabel . '; Codes: ';
$codeCountSuffix = '; Total QR codes: ' . count($printedCodes);
$loggedCodes = [];

foreach ($printedCodes as $printedCode) {
    $candidateCodes = array_merge($loggedCodes, [$printedCode]);
    $candidateDescription = $activityDescription . implode(', ', $candidateCodes);

    if (strlen($candidateDescription . $codeCountSuffix) > 255) {
        break;
    }

    $loggedCodes = $candidateCodes;
}

$activityDescription .= implode(', ', $loggedCodes) . $codeCountSuffix;

try {
    createActivityLog(
        $_SESSION['EmployeeName'] ?? 'Unknown user',
        'Print ' . $equipmentDefinition['label'] . ' QR Codes',
        $activityDescription
    );
} catch (Throwable $activityLogError) {
    error_log('QR print activity log: ' . $activityLogError->getMessage());
}

$filename = $equipmentDefinition['pdf_filename'];
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="' . $filename . '"');
header('Cache-Control: private, max-age=0, must-revalidate');
header('Pragma: public');
header('Content-Length: ' . strlen($pdfContent));
echo $pdfContent;
exit;
