<?php
require_once 'backend/authentication/only-admin.php';
?>
<!DOCTYPE html>
<html lang="en">
<?php include 'partials/header.php'; ?>
<body>
  <?php include 'partials/side-nav.php'; ?>
  <div class="wrapper d-flex flex-column min-vh-100">
    <?php include 'partials/header-nav.php'; ?>
    <main class="body flex-grow-1 bg-body-tertiary">
      <div class="container-fluid py-3 monthly-inventory-page">
        <style>
          .monthly-inventory-page { max-width: 1600px; margin: 0 auto }
          .monthly-inventory { padding: 8px 4px 28px; color: #24334d }
          .monthly-inventory-hero, .monthly-inventory-table-title { display:flex; align-items:flex-start; justify-content:space-between; gap:16px }
          .monthly-inventory-hero { padding:20px 22px; margin-bottom:18px; background:#fff; border:1px solid #e3ebf5; border-radius:14px; box-shadow:0 4px 18px rgba(24,50,85,.045) }
          .monthly-eyebrow { display:block; margin-bottom:5px; color:#1677ff; font-size:.72rem; font-weight:700; letter-spacing:.06em; text-transform:uppercase }
          .monthly-inventory h4, .monthly-inventory h5 { color:#17233c; font-weight:700 }
          .monthly-inventory p { color:#71809a; margin-bottom:0 }
          .monthly-inventory-card { margin-bottom:18px; padding:18px; background:#fff; border:1px solid #e3ebf5; border-radius:14px; box-shadow:0 4px 18px rgba(24,50,85,.045) }
          .monthly-inventory-filters .input-group-text { border-color:#dfe7f2; border-right:0; background:#f8fbff; color:#6b85a8 }
          .monthly-inventory-filters .form-control { border-left:0 }
          .monthly-inventory-filters .form-control:focus { border-color:#7db2ff; box-shadow:0 0 0 3px rgba(22,119,255,.12) }
          .monthly-inventory-table-title { margin-bottom:15px }.monthly-inventory-table-title h5 { font-size:1rem; margin-bottom:4px }.monthly-inventory-table-title p { font-size:.85rem }
          .monthly-inventory-table-wrap { border:1px solid #e9eef5; border-radius:10px }.monthly-inventory .table { min-width:900px; font-size:13px }.monthly-inventory .table th { padding:9px 11px; background:#f5f8fc; border-color:#e9eef5; color:#61718c; font-size:10.5px; font-weight:700; letter-spacing:.035em; text-transform:uppercase; white-space:nowrap }.monthly-inventory .table td { padding:9px 11px; border-color:#e9eef5; color:#24334d; vertical-align:middle }.monthly-inventory .monthly-item-code { display:inline-block; min-width:64px; white-space:nowrap; font-size:13px; font-weight:600 }.monthly-inventory .monthly-inventory-actions { display:flex; justify-content:flex-end; align-items:center; gap:6px; min-width:142px }.monthly-inventory .monthly-action-btn { display:inline-flex; align-items:center; justify-content:center; gap:4px; min-height:30px; padding:4px 8px; border-radius:7px; font-size:12px; font-weight:600; line-height:1; white-space:nowrap }.monthly-inventory .monthly-action-edit { color:#2864a9; background:#f3f8ff; border-color:#cfe1fd }.monthly-inventory .monthly-action-archive { color:#b54747; background:#fff7f7; border-color:#f1cccc }
          .monthly-selected-form { margin-top:14px; padding:9px 12px; border:1px solid #cfe1fd; border-radius:9px; background:#f3f8ff; color:#255898; font-size:.88rem; font-weight:650 }.monthly-condition { display:inline-flex; padding:3px 8px; border-radius:999px; background:#eef5ff; color:#2864a9; font-size:11.5px; font-weight:650; white-space:nowrap }.monthly-remarks { max-width:210px; white-space:normal; color:#60718b }.monthly-empty { padding:32px 16px; text-align:center; color:#71809a }.monthly-empty i { display:block; margin-bottom:8px; color:#82a9d8; font-size:1.65rem }.monthly-empty p { margin-bottom:12px }
          #monthly-inventory-pagination .inspection-pagination, #monthly-archived-pagination .inspection-pagination { display:flex; flex-wrap:wrap; gap:8px; justify-content:flex-end }
          #monthly-inventory-pagination .inspection-page-btn, #monthly-archived-pagination .inspection-page-btn { flex:0 0 38px; width:38px; min-width:38px; height:38px; padding:0; white-space:nowrap }
          #monthly-inventory-pagination .monthly-pagination-nav, #monthly-archived-pagination .monthly-pagination-nav { flex:0 0 auto; width:auto; min-width:76px; padding:0 10px }
          @media (max-width:767.98px) { .monthly-inventory { padding:4px 0 20px }.monthly-inventory-hero { padding:16px; align-items:stretch; flex-direction:column }.monthly-inventory-hero .btn { width:100% }.monthly-inventory-card { padding:14px 10px }.monthly-inventory-table-wrap { border:0; border-radius:0 } #monthly-inventory-pagination .inspection-pagination, #monthly-archived-pagination .inspection-pagination { justify-content:center } }
        </style>
        <?php include 'partials/monthly-inventory-management.php'; ?>
      </div>
    </main>
    <?php include 'partials/footer.php'; ?>
  </div>
  <script src="vendors/@coreui/coreui/js/coreui.bundle.min.js"></script>
  <script src="js/monthly-inventory-management.js?v=<?= filemtime(__DIR__ . '/js/monthly-inventory-management.js') ?>"></script>
  <script src="vendors/simplebar/js/simplebar.min.js"></script>
  <?php include_once 'notification/session_timeout.php'; ?>
</body>
</html>
