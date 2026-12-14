<?php require_once 'backend/controller/InspectionRecordManagementController.php'; ?>
<!DOCTYPE html>
<html lang="en"><?php ob_start();
                include 'partials/header.php';
                $irmHeader = ob_get_clean();
                echo str_replace('</head>', '<link rel="stylesheet" href="css/inspection-record-management.css"><link rel="stylesheet" href="css/inspection-record-management-csk.css"></head>', $irmHeader); ?>

<body>
    <?php include 'partials/side-nav.php'; ?><div class="wrapper d-flex flex-column min-vh-100">
        <main class="body flex-grow-1">
            <div class="container-fluid irm-page">
                <header class="irm-hero">
                    <div class="irm-hero-icon"><i class="bi bi-clipboard2-data"></i></div>
                    <div><span>SUPER ADMIN</span>
                        <h1>Inspection Record Management</h1>
                        <p>Review and correct historical inspection records while preserving their existing approval status.</p>
                    </div>
                    <div class="irm-hero-count"><strong><?= (int)$inspectionRecordManagementTotal ?></strong><small>matching records</small></div>
                </header>
                <form class="irm-filter-card" method="get" id="irmFilterForm">
                    <label class="irm-field irm-search"><span><i class="bi bi-search"></i> Search</span>
                        <div><i class="bi bi-search"></i><input class="form-control" name="search" placeholder="Transaction, reference, code, location..." value="<?= htmlspecialchars($inspectionRecordManagementFilters['search'], ENT_QUOTES, 'UTF-8') ?>"></div>
                    </label>
                    <label class="irm-field"><span><i class="bi bi-boxes"></i> Module</span><select class="form-select" name="module">
                            <option value="">All modules</option><?php foreach (['Fire Extinguisher', 'Chemical Spill Kit', 'Daily Inspection'] as $v): ?><option value="<?= $v ?>" <?= $inspectionRecordManagementFilters['module'] === $v ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?>
                        </select></label>
                    <label class="irm-field"><span><i class="bi bi-buildings"></i> Branch</span><select class="form-select" name="branch">
                            <option value="">All branches</option><?php foreach ($inspectionRecordManagementBranches as $v): ?><option value="<?= htmlspecialchars($v, ENT_QUOTES, 'UTF-8') ?>" <?= $inspectionRecordManagementFilters['branch'] === $v ? 'selected' : '' ?>><?= htmlspecialchars($v, ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?>
                        </select></label>
                    <label class="irm-field"><span><i class="bi bi-check2-circle"></i> Status</span><select class="form-select" name="status">
                            <option value="">All statuses</option><?php foreach (['pending', 'approved', 'rejected', 'mixed'] as $v): ?><option value="<?= $v ?>" <?= $inspectionRecordManagementFilters['status'] === $v ? 'selected' : '' ?>><?= ucfirst($v) ?></option><?php endforeach; ?>
                        </select></label>
                    <label class="irm-field"><span><i class="bi bi-calendar3"></i> Inspection date</span><input class="form-control" type="date" name="date" value="<?= htmlspecialchars($inspectionRecordManagementFilters['date'], ENT_QUOTES, 'UTF-8') ?>"></label>
                    <div class="irm-filter-actions"><button class="btn irm-primary"><i class="bi bi-funnel"></i> Apply</button><a class="btn irm-secondary" href="inspection-record-management.php"><i class="bi bi-arrow-counterclockwise"></i> Clear</a></div>
                </form>
                <section class="irm-record-card">
                    <div class="irm-table-head">
                        <div>
                            <h2>Inspection transactions</h2>
                            <p>Historical records are retained and can be reviewed from their original transaction.</p>
                        </div><span><?= (int)$inspectionRecordManagementTotal ?> total</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table irm-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Transaction</th>
                                    <th>Module</th>
                                    <th>Inspection reference</th>
                                    <th>Branch</th>
                                    <th>Submitted by</th>
                                    <th>Submission date</th>
                                    <th>Status</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($inspectionRecordManagementRecords as $row): ?><tr>
                                        <td><span class="irm-transaction">#<?= (int)$row['transaction_id'] ?></span></td>
                                        <td><span class="irm-module"><?= htmlspecialchars($row['module'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                        <td><strong><?= htmlspecialchars((string)$row['inspection_reference'], ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars($row['record_code'], ENT_QUOTES, 'UTF-8') ?></small></td>
                                        <td><?= htmlspecialchars($row['branch'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($row['submitted_by'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars(date('M d, Y g:i A', strtotime($row['submission_date'])), ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><span class="irm-status <?= htmlspecialchars(strtolower($row['status']), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(ucfirst($row['status']), ENT_QUOTES, 'UTF-8') ?></span></td>
                                        <td class="text-end"><button type="button" class="btn irm-view" data-id="<?= (int)$row['transaction_id'] ?>"><i class="bi bi-eye"></i> View</button></td>
                                    </tr><?php endforeach; ?>
                                <?php if (!$inspectionRecordManagementRecords): ?><tr>
                                        <td colspan="8">
                                            <div class="irm-empty"><i class="bi bi-search"></i><strong>No inspection records found</strong><span>Clear a filter or change the search text.</span></div>
                                        </td>
                                    </tr><?php endif; ?></tbody>
                        </table>
                    </div>
                    <?php
                    // The shared header sets a relative <base> tag. Use the explicit page filename so
                    // pagination always requests this PHP page instead of the project directory.
                    $query = $_GET;
                    unset($query['page']);
                    $pageUrl = function ($p) use ($query) {
                        $query['page'] = $p;
                        return 'inspection-record-management.php?' . http_build_query($query);
                    };
                    $pages = array_unique(array_filter([1, $inspectionRecordManagementPage - 1, $inspectionRecordManagementPage, $inspectionRecordManagementPage + 1, $inspectionRecordManagementPages], fn($p) => $p >= 1 && $p <= $inspectionRecordManagementPages));
                    sort($pages);
                    ?>
                    <footer class="irm-pagination"><span>Page <?= $inspectionRecordManagementPage ?> of <?= $inspectionRecordManagementPages ?></span>
                        <nav aria-label="Inspection record pages"><?php $atFirst = $inspectionRecordManagementPage <= 1;
                                                                    $atLast = $inspectionRecordManagementPage >= $inspectionRecordManagementPages; ?><a class="irm-page-btn <?= $atFirst ? 'is-disabled' : '' ?>" href="<?= $atFirst ? '#' : htmlspecialchars($pageUrl(1), ENT_QUOTES, 'UTF-8') ?>" <?= $atFirst ? 'aria-disabled="true" tabindex="-1"' : '' ?> aria-label="First page"><i class="bi bi-chevron-bar-left"></i></a><a class="irm-page-btn <?= $atFirst ? 'is-disabled' : '' ?>" href="<?= $atFirst ? '#' : htmlspecialchars($pageUrl($inspectionRecordManagementPage - 1), ENT_QUOTES, 'UTF-8') ?>" <?= $atFirst ? 'aria-disabled="true" tabindex="-1"' : '' ?> aria-label="Previous page"><i class="bi bi-chevron-left"></i></a><?php foreach ($pages as $p): ?><a class="irm-page-btn <?= $p === $inspectionRecordManagementPage ? 'active' : '' ?>" href="<?= htmlspecialchars($pageUrl($p), ENT_QUOTES, 'UTF-8') ?>" <?= $p === $inspectionRecordManagementPage ? 'aria-current="page"' : '' ?>><?= $p ?></a><?php endforeach; ?><a class="irm-page-btn <?= $atLast ? 'is-disabled' : '' ?>" href="<?= $atLast ? '#' : htmlspecialchars($pageUrl($inspectionRecordManagementPage + 1), ENT_QUOTES, 'UTF-8') ?>" <?= $atLast ? 'aria-disabled="true" tabindex="-1"' : '' ?> aria-label="Next page"><i class="bi bi-chevron-right"></i></a><a class="irm-page-btn <?= $atLast ? 'is-disabled' : '' ?>" href="<?= $atLast ? '#' : htmlspecialchars($pageUrl($inspectionRecordManagementPages), ENT_QUOTES, 'UTF-8') ?>" <?= $atLast ? 'aria-disabled="true" tabindex="-1"' : '' ?> aria-label="Last page"><i class="bi bi-chevron-bar-right"></i></a></nav>
                    </footer>
                </section>
            </div>
        </main>
    </div>
    <div class="modal fade" id="irmDetailsModal" tabindex="-1" aria-labelledby="irmDetailsTitle">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content irm-modal">
                <div class="modal-header">
                    <div><span class="irm-modal-eyebrow">RECORD DETAILS</span>
                        <h5 class="modal-title" id="irmDetailsTitle">Inspection details</h5>
                        <p id="irmModalDescription">Loading selected inspection record.</p>
                    </div><button class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="irmDetailsBody">
                    <div class="irm-loading"><span class="spinner-border spinner-border-sm"></span> Loading inspection details…</div>
                </div>
                <div class="modal-footer" id="irmModalFooter"><button class="btn irm-secondary" data-bs-dismiss="modal">Cancel</button></div>
            </div>
        </div>
    </div>
    <div id="irmToast" class="irm-toast" role="status" aria-live="polite"></div>
    <script src="vendors/@coreui/coreui/js/coreui.bundle.min.js"></script>
    <script src="vendors/simplebar/js/simplebar.min.js"></script>
    <script src="js/inspection-record-management.js"></script>
</body>

</html>
