<?php

    require_once 'backend/authentication/SessionChecker.php';
    require_once 'backend/model/DailyReportsModel.php';

    $role = strtolower(trim((string)($_SESSION['Role'] ?? '')));
    $branch = trim((string)($_GET['branch'] ?? ($role === 'super admin' ? '' : ($_SESSION['Branch'] ?? ''))));
    if (!in_array($role, array('admin', 'super admin'), true)) $branch = trim((string)$_SESSION['Branch']);

    $forms = dailyReportsForms($branch);
    $categoryId = (int)($_GET['category_id'] ?? ($forms[0]['category_id'] ?? 0));
    $month = preg_match('/^\d{4}-\d{2}$/', (string)($_GET['month'] ?? '')) ? $_GET['month'] : date('Y-m');
    $manilaToday = (new DateTimeImmutable('now', new DateTimeZone('Asia/Manila')))->format('Y-m-d');
?>

<!DOCTYPE html>
<html lang="en">
    
<?php
    ob_start();
    include 'partials/header.php';
    $dailyReportsHead = ob_get_clean();
    echo str_replace('</head>', '<link rel="stylesheet" href="css/daily-reports.css"></head>', $dailyReportsHead);
?>


<body class="daily-reports-page">
    <?php include 'partials/side-nav.php'; ?>
    <div class="wrapper d-flex flex-column min-vh-100">
        <?php include 'partials/header-nav.php'; ?><main class="body daily-reports-main flex-grow-1 p-3 p-md-4 bg-body-tertiary">
            <div class="container-fluid daily-reports-container">
                <div class="bg-white rounded-4 border p-3 p-md-4 daily-reports-panel">
                    <h3 class="mb-1">Daily Reports</h3>
                    <p class="text-body-secondary">Monthly Daily Inspection status and No Work scheduling.</p>
                    <form class="row g-2 align-items-center" method="get">
                        <div class="col-md-5"><select class="form-select" name="category_id" onchange="this.form.submit()"><?php foreach ($forms as $form): ?><option value="<?= (int)$form['category_id'] ?>" <?= $categoryId === (int)$form['category_id'] ? 'selected' : '' ?>><?= htmlspecialchars($form['category'] . ' (' . $form['branch'] . ')') ?></option><?php endforeach ?></select></div>
                        <div class="col-md-3"><input class="form-control" type="month" name="month" value="<?= htmlspecialchars($month) ?>" onchange="this.form.submit()"></div>
                        <div class="col-12 col-md-auto ms-md-auto d-grid"><a class="btn btn-primary daily-reports-pdf-btn d-inline-flex align-items-center justify-content-center" target="_blank" href="backend/controller/DailyReportsPdfController.php?category_id=<?= $categoryId ?>&month=<?= urlencode($month) ?>"><i class="bi bi-file-earmark-pdf me-2"></i>Print PDF</a></div>
                    </form>
                    <div class="daily-reports-calendar-nav mt-4"><a class="btn btn-outline-primary btn-sm" href="daily-reports.php?category_id=<?= $categoryId ?>&month=<?= date('Y-m', strtotime($month . '-01 -1 month')) ?>">Previous</a><strong id="calendarTitle"><?= date('F Y', strtotime($month . '-01')) ?></strong><a class="btn btn-outline-primary btn-sm" href="daily-reports.php?category_id=<?= $categoryId ?>&month=<?= date('Y-m', strtotime($month . '-01 +1 month')) ?>">Next</a></div>
                    <div id="dailyCalendar" class="row row-cols-7 g-2 mt-3"></div>
                    <div class="small mt-3"><span class="badge bg-secondary">NW</span> No Work <span class="badge bg-warning text-dark">Pending</span> <span class="badge bg-success">Approved</span> <span class="badge bg-danger">Rejected</span> <span class="badge daily-calendar-status-missing">No Inspection Recorded</span></div>
                </div>
            </div>
        </main><?php include 'partials/daily-inspection-review-modal.php'; ?><?php include 'partials/daily-reports-remove-nw-modal.php'; ?><div class="modal fade" id="dailyDateDetailsModal" tabindex="-1" aria-labelledby="selectedDateTitle" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <div><h5 class="modal-title" id="selectedDateTitle">Select a date</h5><p class="daily-date-modal-subtitle mb-0">Daily Inspection Records <span id="dailyDateRecordCount" class="daily-date-record-count d-none"></span></p></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body"><div id="dailyDateRecords" class="vstack gap-2"></div></div>
                    <div class="modal-footer"><button id="setNoWork" class="btn btn-primary d-none">Set No Work</button><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button></div>
                </div>
            </div>
        </div><div class="modal fade" id="nwModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="nwTitle">Set No Work</h5><button class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div id="nwError" class="alert alert-danger d-none"></div>
                        <p id="nwContext" class="daily-nw-context"></p><label for="nwReason" class="form-label">Reason</label><textarea id="nwReason" class="form-control" rows="3" placeholder="Describe why inspections are not scheduled for this date."></textarea>
                    </div>
                    <div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button id="nwSave" class="btn btn-primary">Confirm No Work</button></div>
                </div>
            </div>
        </div><?php include 'partials/footer.php'; ?></div>
    <script src="vendors/@coreui/coreui/js/coreui.bundle.min.js"></script>
    <script src="vendors/simplebar/js/simplebar.min.js"></script>
    <script src="js/daily-inspection-review.js"></script>
    <script>
        window.dailyReport = {
            category: <?= $categoryId ?>,
            branch: <?= json_encode($branch) ?>,
            month: <?= json_encode($month) ?>,
            today: <?= json_encode($manilaToday) ?>,
            canManage: <?= json_encode(in_array($role, ['admin', 'super admin'], true)) ?>
        };
    </script>
    <script src="js/daily-reports.js"></script>
    <script src="js/daily-reports-no-work.js"></script>
</body>

</html>
