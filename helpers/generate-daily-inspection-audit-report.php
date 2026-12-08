<?php

// Rendering only: authorization and Daily Inspection data selection remain in the controller/model.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/../vendor/autoload.php';

function dailyAuditMonthHeader($pdf, $report, $month, $days, $widths, $continuation = false)
{
    $tableWidth = array_sum($widths);
    $left = 10;
    if (!$continuation) {
        $pdf->AddPage('L', 'A4');
        $pdf->SetFont('dejavusans', 'B', 10);
        $pdf->Cell($tableWidth, 5, 'KANE PACKAGE PHILIPPINE INC.', 0, 1, 'C');
        $pdf->SetFont('dejavusans', 'B', 9);
        $pdf->Cell($tableWidth, 5, 'ANNUAL DAILY INSPECTION MONITORING REPORT', 0, 1, 'C');
        $pdf->SetFont('dejavusans', 'B', 8);
        $pdf->Cell($tableWidth, 5, strtoupper($report['category']), 0, 1, 'C');
        $logo = __DIR__ . '/../assets/img/KPPI-LOGO.webp';
        $seal = __DIR__ . '/../assets/img/ERT-LOGO.webp';
        if (file_exists($logo)) $pdf->Image($logo, 10, 8, 42, 7, 'webp');
        if (file_exists($seal)) $pdf->Image($seal, 274, 7, 10, 10, 'webp');
        $pdf->SetFont('dejavusans', '', 6.5);
        $pdf->Cell($tableWidth, 4, 'Reporting Year: ' . $report['year'] . '     Branch: ' . $report['branch'], 0, 1, 'L');
        $pdf->Cell($tableWidth, 4, 'Legend: ' . "\xE2\x9C\x93" . ' Approved     P Pending     ' . "\xE2\x9C\x95" . ' Not inspected     NW No Work', 0, 1, 'L');
        $pdf->Ln(1);
    }
    $pdf->SetFont('dejavusans', 'B', 7.5);
    $pdf->Cell($tableWidth, 5, strtoupper($month) . ' ' . $report['year'] . ($continuation ? ' (CONTINUED)' : ''), 0, 1, 'L');
    $headers = array_merge(['No.', 'Location', 'Parameter'], range(1, $days));
    $x = $left;
    $y = $pdf->GetY();
    $pdf->SetFont('dejavusans', 'B', 5.6);
    foreach ($headers as $index => $header) {
        $pdf->MultiCell($widths[$index], 6, (string) $header, 1, 'C', false, 0, $x, $y, true, 0, false, true, 6, 'M');
        $x += $widths[$index];
    }
    $pdf->SetXY($left, $y + 6);
}

function dailyAuditIndicator($value)
{
    if ($value === 'approved') return ["\xE2\x9C\x93", [25, 128, 67]];
    if ($value === 'pending') return ['P', [186, 132, 0]];
    if ($value === 'nw') return ['NW', [105, 112, 120]];
    return ["\xE2\x9C\x95", [190, 39, 45]];
}

function generateDailyInspectionAuditReportPdf($report)
{
    $pdf = new TCPDF('L', 'mm', 'A4', true, 'UTF-8', false);
    $pdf->SetCreator('SMS Audit & Reports');
    $pdf->SetTitle('Annual Daily Inspection Monitoring Report - ' . $report['category']);
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    $pdf->SetMargins(10, 8, 10);
    $pdf->SetAutoPageBreak(false);
    $pdf->SetDrawColor(0, 0, 0);
    $pdf->SetLineWidth(0.12);
    $months = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
    $year = (int) $report['year'];
    foreach ($months as $monthNumber => $month) {
        $days = cal_days_in_month(CAL_GREGORIAN, $monthNumber + 1, $year);
        $tableWidth = 277;
        $fixed = 8 + 45 + 58;
        $dayWidth = ($tableWidth - $fixed) / $days;
        $widths = array_merge([8, 45, 58], array_fill(0, $days, $dayWidth));
        dailyAuditMonthHeader($pdf, $report, $month, $days, $widths);
        $lastLocation = null;
        $number = 1;
        foreach ($report['rows'] as $row) {
            $height = max(5.5, $pdf->getStringHeight($widths[1], (string) $row['location']), $pdf->getStringHeight($widths[2], (string) $row['parameter']));
            if ($pdf->GetY() + $height > 196) {
                dailyAuditMonthHeader($pdf, $report, $month, $days, $widths, true);
                $lastLocation = null;
            }
            $datePrefix = sprintf('%04d-%02d-', $year, $monthNumber + 1);
            $cells = [(string) $number, $lastLocation === $row['location'] ? '' : (string) $row['location'], (string) $row['parameter']];
            for ($day = 1; $day <= $days; $day++) {
                $date = $datePrefix . str_pad((string) $day, 2, '0', STR_PAD_LEFT);
                $cells[] = !empty($report['no_work_dates'][$date]) ? 'nw' : ($row['indicators'][$date] ?? 'missing');
            }
            $x = 10;
            $y = $pdf->GetY();
            foreach ($cells as $index => $cell) {
                if ($index >= 3) [$text, $color] = dailyAuditIndicator($cell);
                else { $text = $cell; $color = [0, 0, 0]; }
                $pdf->SetTextColor($color[0], $color[1], $color[2]);
                $pdf->SetFont('dejavusans', $index >= 3 ? 'B' : '', $index >= 3 ? 5.5 : 6);
                $pdf->MultiCell($widths[$index], $height, $text, 1, $index >= 3 || $index === 0 ? 'C' : 'L', false, 0, $x, $y, true, 1, false, true, $height, 'M');
                $x += $widths[$index];
            }
            $pdf->SetTextColor(0, 0, 0);
            $pdf->SetXY(10, $y + $height);
            $lastLocation = $row['location'];
            $number++;
        }
        if (!$report['rows']) {
            $pdf->SetFont('dejavusans', '', 7);
            $pdf->Cell($tableWidth, 7, 'No active Daily Inspection parameters are available for this category and branch.', 1, 1, 'C');
        }
    }
    $pages = $pdf->getNumPages();
    for ($page = 1; $page <= $pages; $page++) {
        $pdf->setPage($page);
        $pdf->SetXY(10, 201);
        $pdf->SetFont('dejavusans', '', 6);
        $pdf->Cell(277, 3, 'Page ' . $page . ' of ' . $pages, 0, 0, 'R');
    }
    return $pdf->Output('', 'S');
}
