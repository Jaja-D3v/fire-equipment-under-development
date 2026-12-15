<?php

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/../vendor/autoload.php';

function dailyChecklistText($value)
{
    return trim((string)$value);
}

function dailyChecklistMark($statuses)
{
    $marks = array();
    foreach (array_keys((array)$statuses) as $status) {
        if ($status === 'Good') $marks[] = "\xE2\x9C\x93";
        elseif ($status === 'No Good') $marks[] = 'X';
        elseif ($status === 'N/A') $marks[] = 'N/A';
    }
    return implode('/', array_unique($marks));
}

function dailyChecklistDrawVerticalName($pdf, $names, $x, $y, $cellWidth, $rowHeight)
{
    $nameText = implode("\n", (array) $names);
    if ($nameText === '') return;

    $centerX = $x + ($cellWidth / 2);
    $centerY = $y + ($rowHeight / 2);
    $pdf->StartTransform();
    $pdf->Rotate(90, $centerX, $centerY);
    $pdf->SetFont('dejavusans', '', 7.5);
    $pdf->MultiCell(
        $rowHeight - 3,
        $cellWidth - 1,
        $nameText,
        0,
        'C',
        false,
        0,
        $centerX - (($rowHeight - 3) / 2),
        $centerY - (($cellWidth - 1) / 2),
        true,
        0,
        false,
        true,
        $cellWidth - 1,
        'M'
    );
    $pdf->StopTransform();
}

function dailyChecklistHeader($pdf, $report, $days, $widths, $continuation = false)
{
    $pdf->AddPage('L', 'A3');
    $left = 10;
    $tableWidth = array_sum($widths);
    $logo = __DIR__ . '/../assets/img/KPPI-LOGO.webp';
    $ert = __DIR__ . '/../assets/img/ERT-LOGO.webp';
    if (file_exists($logo)) $pdf->Image($logo, $left, 8, 55, 10, 'webp');
    if (file_exists($ert)) $pdf->Image($ert, 398, 4, 15, 15, 'webp');

    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetFont('dejavusans', 'B', 10);
    $pdf->SetXY($left, 8);
    $pdf->Cell($tableWidth, 5, strtoupper(dailyChecklistText($report['category'])), 0, 1, 'C');
    $pdf->SetFont('dejavusans', 'B', 8.5);
    $pdf->SetX($left);
    $pdf->Cell($tableWidth, 4.5, 'INSPECTION CHECKSHEET' . ($continuation ? ' (CONTINUED)' : ''), 0, 1, 'C');
    $pdf->SetFont('dejavusans', 'B', 8.5);
    $pdf->SetXY($left, 20);
    $pdf->Cell($tableWidth / 2, 4, 'Branch: ' . dailyChecklistText($report['branch']), 0, 0, 'L');
    $pdf->Cell($tableWidth / 2, 4, 'Month: ' . date('F Y', strtotime($report['month'] . '-01')), 0, 1, 'R');
    $pdf->SetXY($left, 25);
    $headers = array_merge(array('Parameter', 'What to Check', 'How to Check'), range(1, $days));
    $x = $left;
    $y = 25;
    $pdf->SetFillColor(78, 84, 90);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('dejavusans', 'B', 10.5);
    foreach ($headers as $index => $header) {
        $pdf->MultiCell($widths[$index], 8, (string)$header, 1, 'C', true, 0, $x, $y, true, 0, false, true, 8, 'M');
        $x += $widths[$index];
    }
    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetXY($left, $y + 8);
}


function dailyChecklistDrawParameterSegment($pdf, $parameter, $segment, $x, $y, $widths, $days, $report, $height, $continued)
{
    $parameterText = dailyChecklistText($parameter['parameter']);

    if ($parameter['location'] !== '') {
        $parameterText .= "\n" . dailyChecklistText($parameter['location']);
    }

    if ($continued) {
        $parameterText .= "\n(continued)";
    }

    $pdf->SetFont('dejavusans', '', 8.5);
    $pdf->MultiCell(
        $widths[0],
        $height,
        $parameterText,
        1,
        'C',
        false,
        0,
        $x,
        $y,
        true,
        1,
        false,
        true,
        $height,
        'M'
    );

    $rowY = $y;

    foreach ($segment as $item) {
        $rowHeight = $item['height'];
        $cellX = $x + $widths[0];

        // What to Check - left aligned, vertically centered
        $pdf->SetFont('dejavusans', '', 8);
        $pdf->MultiCell(
            $widths[1],
            $rowHeight,
            dailyChecklistText($item['what_to_check']),
            'LBR',
            'C',
            false,
            0,
            $cellX,
            $rowY,
            true,
            1,
            false,
            true,
            $rowHeight,
            'M'
        );

        $cellX += $widths[1];

        // How to Check - horizontally and vertically centered
        $pdf->MultiCell(
            $widths[2],
            $rowHeight,
            dailyChecklistText($item['how_to_check']),
            'LBR',
            'C',
            false,
            0,
            $cellX,
            $rowY,
            true,
            1,
            false,
            true,
            $rowHeight,
            'M'
        );

        $cellX += $widths[2];

        // Daily inspection marks
        for ($day = 1; $day <= $days; $day++) {
            $date = $report['month'] . '-' . str_pad((string)$day, 2, '0', STR_PAD_LEFT);

            $mark = dailyChecklistMark($item['marks'][$date] ?? array());

            if (
                $mark === '' &&
                empty($report['inspection_dates'][$date]) &&
                !empty($report['no_work_dates'][$date])
            ) {
                $mark = 'NW';
            }

            $isNoWork = $mark === 'NW';
            if ($isNoWork) {
                // Match the existing table header treatment for No Work days.
                $pdf->SetFillColor(78, 84, 90);
                $pdf->SetTextColor(255, 255, 255);
            } elseif ($mark === 'X') {
                $pdf->SetTextColor(220, 38, 38);
            } else {
                $pdf->SetTextColor(0, 0, 0);
            }

            $pdf->SetFont('dejavusans', $mark === 'X' ? 'B' : '', 8.2);

            $pdf->MultiCell(
                $widths[$day + 2],
                $rowHeight,
                $mark,
                'LBR',
                'C',
                $isNoWork,
                0,
                $cellX,
                $rowY,
                true,
                1,
                false,
                true,
                $rowHeight,
                'M'
            );

            $cellX += $widths[$day + 2];
        }

        $rowY += $rowHeight;
    }
}




function dailyChecklistDrawInspectorSection($pdf, $report, $days, $widths)
{
    $left = 10;
    $tableWidth = array_sum($widths);
    $minimumHeight = 40;
    $maximumHeight = 80;
    $headerHeight = 6;
    $signatureWidth = $widths[0] + $widths[1] + $widths[2];
    $inspectedBy = implode(' / ', $report['inspected_by'] ?? array());
    $approvedBy = implode(' / ', $report['approved_by'] ?? array());

    // Keep the legend with its inspection/approval block. Previously the legend could
    // remain at the bottom of one page while the block moved to the top of the next.
    // A3 landscape is 297mm tall. The table starts at x=10 and ends at x=410,
    // so reserve the matching 10mm physical margin below the final content.
    $contentBottom = 287;
    $sectionLeadHeight = 3 + 4 + 2 + $headerHeight;
    if ($pdf->GetY() + $sectionLeadHeight + $minimumHeight > $contentBottom) {
        dailyChecklistHeader($pdf, $report, $days, $widths, true);
    }
    // Expand the approval table with the available final-page space, but cap it so a
    // sparse report does not create page-filling empty signature cells.
    $availableHeight = $contentBottom - $pdf->GetY() - $sectionLeadHeight;
    $height = min($maximumHeight, max($minimumHeight, $availableHeight));

    // Add 3mm space above the Legend
    $pdf->Ln(3);

    $pdf->SetFont('dejavusans', '', 10);
    $pdf->SetTextColor(0, 0, 0);

    $pdf->Cell(
        $tableWidth,
        4,
        "Legend: \xE2\x9C\x93 Operational / Inspected OK     X Not Operational / Defective     N/A Not Specified / Not Applicable     NW No Work     Blank No submitted inspection result",
        0,
        1,
        'L'
    );

    $y = $pdf->GetY() + 2;

    // Signature header

    $pdf->SetFillColor(78, 84, 90);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('dejavusans', 'B', 9.5);

    $signatureRowHeight = $height / 2;
    $pdf->MultiCell(
        $signatureWidth,
        $headerHeight,
        'Inspection and Approval',
        1,
        'C',
        true,
        0,
        $left,
        $y,
        true,
        0,
        false,
        true,
        $headerHeight,
        'M'
    );

    $x = $left + $signatureWidth;

    for ($day = 1; $day <= $days; $day++) {
        $pdf->MultiCell(
            $widths[$day + 2],
            $headerHeight,
            (string)$day,
            1,
            'C',
            true,
            0,
            $x,
            $y,
            true,
            0,
            false,
            true,
            $headerHeight,
            'M'
        );

        $x += $widths[$day + 2];
    }

    // Signature area
    $y += $headerHeight;

    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetFont('dejavusans', '', 9.5);

    // Left signature cell
    $pdf->MultiCell(
        $signatureWidth,
        $height + 5,
        '',
        1,
        'C',
        false,
        0,
        $left,
        $y,
        true,
        0,
        false,
        true,
        $height + 5,
        'M'
    );

    // Signature divider
    $pdf->Line(
        $left,
        $y + $signatureRowHeight,
        $left + $signatureWidth,
        $y + ($height / 2)
    );

    // Inspected by
    $pdf->SetFont('dejavusans', 'B', 8);
    $pdf->MultiCell(
        $signatureWidth,
        4,
        'Inspected by:',
        0,
        'L',
        false,
        0,
        $left + 3,
        $y + 3,
        true,
        0,
        false,
        true,
        4,
        'M'
    );

    $pdf->SetFont('dejavusans', '', 9);
    $pdf->MultiCell(
        $signatureWidth - 6,
        7,
        $inspectedBy,
        0,
        'C',
        false,
        0,
        $left + 3,
        $y + 4 + max(4, ($signatureRowHeight - 11) / 2),
        true,
        0,
        false,
        true,
        7,
        'M'
    );

    // Verified and approved by
    $pdf->SetFont('dejavusans', 'B', 8);
    $pdf->MultiCell(
        $signatureWidth,
        4,
        'Verified & Approved by:',
        0,
        'L',
        false,
        0,
        $left + 3,
        $y + $signatureRowHeight + 3,
        true,
        0,
        false,
        true,
        4,
        'M'
    );

    $pdf->SetFont('dejavusans', '', 10);
    $pdf->MultiCell(
        $signatureWidth - 6,
        7,
        $approvedBy,
        0,
        'C',
        false,
        0,
        $left + 3,
        $y + $signatureRowHeight + 4 + max(4, ($signatureRowHeight - 11) / 2),
        true,
        0,
        false,
        true,
        7,
        'M'
    );

    // Daily inspector names
    $x = $left + $signatureWidth;

    for ($day = 1; $day <= $days; $day++) {
        $date = $report['month'] . '-' . str_pad((string)$day, 2, '0', STR_PAD_LEFT);
        $cellWidth = $widths[$day + 2];

        $pdf->MultiCell(
            $cellWidth,
            $height + 5,
            '',
            1,
            'C',
            false,
            0,
            $x,
            $y,
            true,
            1,
            false,
            true,
            $height + 5,
            'M'
        );

        // Keep the same two-row signature structure as the left-hand section.
        // Submitted-by belongs to the inspection date; reviewed-by belongs to its actual approval date.
        $pdf->Line($x, $y + $signatureRowHeight, $x + $cellWidth, $y + $signatureRowHeight);
        dailyChecklistDrawVerticalName($pdf, $report['inspectors'][$date] ?? array(), $x, $y, $cellWidth, $signatureRowHeight);
        dailyChecklistDrawVerticalName($pdf, $report['approvers'][$date] ?? array(), $x, $y + $signatureRowHeight, $cellWidth, $signatureRowHeight);

        $x += $cellWidth;
    }

    $pdf->SetXY($left, $y + $height + 3);
    $pdf->SetFont('dejavusans', '', 9.5);
    $pdf->SetTextColor(0, 0, 0);
}

function generateDailyInspectionChecklistReportPdf($report)
{
    $pdf = new TCPDF('L', 'mm', 'A3', true, 'UTF-8', false);
    $pdf->SetCreator('KP SAFEHUB');
    $pdf->SetAuthor('Kane Package Philippine Inc.');
    $pdf->SetTitle('Monthly Inspection Checksheet - ' . $report['category']);
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    $pdf->SetMargins(10, 7, 10);
    $pdf->SetAutoPageBreak(false);
    $pdf->SetDrawColor(78, 84, 90);
    $pdf->SetLineWidth(0.12);
    $pdf->SetCellPaddings(0.25, 0.25, 0.25, 0.25);

    $days = cal_days_in_month(CAL_GREGORIAN, (int)substr($report['month'], 5, 2), (int)substr($report['month'], 0, 4));
    $tableWidth = 400;
    $fixedWidth = 45 + 68 + 50;
    $dayWidth = ($tableWidth - $fixedWidth) / $days;
    $widths = array_merge(array(45, 68, 50), array_fill(0, $days, $dayWidth));
    dailyChecklistHeader($pdf, $report, $days, $widths);

    foreach ($report['parameters'] as $parameter) {
        foreach ($parameter['items'] as $index => $item) {
            $pdf->SetFont('dejavusans', '', 8);
            $parameter['items'][$index]['height'] = max(7.5, $pdf->getStringHeight($widths[1], dailyChecklistText($item['what_to_check'])), $pdf->getStringHeight($widths[2], dailyChecklistText($item['how_to_check'])));
        }
        $offset = 0;
        $continued = false;
        while ($offset < count($parameter['items'])) {
            // Use the same physical content boundary as the final approval section.
            // The page number is drawn at Y=291, so inspection rows may use the
            // area through Y=287 without colliding with the footer. Do not reserve
            // the approval section here: it is only drawn after every checklist row.
            $available = 287 - $pdf->GetY();
            $segment = array();
            $segmentHeight = 0;
            while ($offset < count($parameter['items'])) {
                $next = $parameter['items'][$offset];
                if ($segment && $segmentHeight + $next['height'] > $available) break;
                $segment[] = $next;
                $segmentHeight += $next['height'];
                $offset++;
            }
            if (!$segment) {
                dailyChecklistHeader($pdf, $report, $days, $widths, true);
                continue;
            }
            $segmentY = $pdf->GetY();
            dailyChecklistDrawParameterSegment($pdf, $parameter, $segment, 10, $segmentY, $widths, $days, $report, $segmentHeight , $continued);
            // The cells are positioned explicitly, so TCPDF's cursor is not a reliable
            // source for the next row. Advance exactly once from the captured start.
            $pdf->SetXY(10, $segmentY + $segmentHeight);
            $continued = true;
            if ($offset < count($parameter['items'])) dailyChecklistHeader($pdf, $report, $days, $widths, true);
        }
    }
    if (!$report['parameters']) {
        $pdf->SetFont('dejavusans', '', 7);
        $pdf->Cell($tableWidth, 8, 'No active Daily Inspection checklist parameters are available for this category and branch.', 1, 1, 'C');
    }
    dailyChecklistDrawInspectorSection($pdf, $report, $days, $widths);

    $pageCount = $pdf->getNumPages();
    for ($page = 1; $page <= $pageCount; $page++) {
        $pdf->setPage($page);
        // Keep the page number below the 10mm report-content margin.
        $pdf->SetXY(10, 291);
        $pdf->SetFont('dejavusans', '', 5.5);
        $pdf->Cell(400, 3, 'Page ' . $page . ' of ' . $pageCount, 0, 0, 'R');
    }
    return $pdf->Output('', 'S');
}
