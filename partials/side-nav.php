<style>
  /* SAFETRACK lockup, scoped to the shared sidebar partial. */
  #sidebar .safetrack-brand {
    align-items: center;
    color: #ffffff;
  }

  #sidebar .safetrack-brand-full {
    display: flex;
    align-items: center;
    gap: 11px;
    min-width: 0;
  }

  #sidebar .safetrack-icon-tile {
    display: inline-flex;
    flex: 0 0 42px;
    width: 42px;
    height: 42px;
    align-items: center;
    justify-content: center;
    color: #76b6ff;
    background: linear-gradient(145deg, rgba(56, 132, 231, .24), rgba(14, 65, 121, .72));
    border: 1px solid rgba(134, 190, 255, .3);
    border-radius: 12px;
    box-shadow: inset 3px 0 0 rgba(255, 255, 255, .86), inset 0 1px 0 rgba(255, 255, 255, .1), 0 6px 14px rgba(0, 12, 31, .2);
  }

  #sidebar .safetrack-icon-tile i {
    font-size: 23px;
    line-height: 1;
  }

  #sidebar .safetrack-brand-copy {
    display: flex;
    min-width: 0;
    flex-direction: column;
    gap: 4px;
    line-height: 1;
  }

  #sidebar .safetrack-brand-name {
    color: #f1f9ff;
    font-family: Arial, Helvetica, sans-serif;
    font-size: 20px;
    font-style: italic;
    font-weight: 900;
    letter-spacing: -.55px;
    text-shadow: 0 2px 5px rgba(0, 0, 0, .2);
  }

  #sidebar .safetrack-brand-name .safetrack-accent {
    color: #79b8ff;
  }

  #sidebar .safetrack-brand-subtitle {
    color: rgba(255, 255, 255, .68);
    font-size: 8.5px;
    font-weight: 700;
    letter-spacing: .115em;
    text-transform: uppercase;
  }

  #sidebar .safetrack-brand-narrow {
    display: none;
  }

  @media (min-width: 992px) {

    #sidebar.sidebar-narrow .safetrack-brand-full,
    #sidebar.sidebar-narrow-unfoldable:not(:hover) .safetrack-brand-full {
      display: none;
    }

    #sidebar.sidebar-narrow .safetrack-brand-narrow,
    #sidebar.sidebar-narrow-unfoldable:not(:hover) .safetrack-brand-narrow {
      display: inline-flex;
    }

    #sidebar.sidebar-narrow .safetrack-icon-tile,
    #sidebar.sidebar-narrow-unfoldable:not(:hover) .safetrack-icon-tile {
      flex-basis: 38px;
      width: 38px;
      height: 38px;
    }
  }
</style>

<div class="sidebar sidebar-dark sidebar-fixed border-end" id="sidebar">
  <div class="sidebar-header border-bottom">

    <div class="sidebar-brand safetrack-brand d-flex">
      <div class="safetrack-brand-full sidebar-brand-full">
        <span class="safetrack-icon-tile" aria-hidden="true">
          <i class="fa-solid fa-shield-halved"></i>
        </span>
        <div class="safetrack-brand-copy">
          <span class="safetrack-brand-name"><span class="safetrack-accent">SAFE</span>TRACK</span>
          <span class="safetrack-brand-subtitle">Equipment Management System</span>
        </div>
      </div>
      <span class="safetrack-icon-tile safetrack-brand-narrow sidebar-brand-narrow" aria-label="SAFETRACK">
        <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
      </span>
    </div>

    <button class="btn-close d-lg-none" type="button" data-coreui-theme="dark" aria-label="Close" onclick="coreui.Sidebar.getOrCreateInstance(document.querySelector('#sidebar')).toggle()"></button>
  </div>
  <ul class="sidebar-nav" data-coreui="navigation" data-simplebar>

    <li class="nav-title">Navigation</li>

    <!-- For super admin access -->
    <?php if (($_SESSION['Role'] ?? '') === 'Super Admin'): ?>
      <li class="nav-title">SUPER ADMIN</li>
      <li class="nav-item">
        <a class="nav-link" href="super-admin-monitoring.php">
          <i class="fa-solid fa-chart-line" style="margin-right: 10px;"></i>
          System Usage &amp; Monitoring
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'inspection-record-management.php' ? 'active' : '' ?>" href="inspection-record-management.php">
          <i class="bi bi-clipboard-data me-2"></i>
          Inspection Record Management
        </a>
      </li>
    <?php endif; ?>


    <li class="nav-item">

      <!-- side-bar navigation -->
      <a class="nav-link" href="dashboard.php">
        <i class="fa-solid fa-gauge"></i>
        Dashboard
      </a>
    </li>

    <?php if (in_array(strtolower(trim($_SESSION['Role'] ?? '')), ['inspector', 'super admin', 'admin'], true)): ?>

      <?php
      $rejectedInspectorName = trim($_SESSION['EmployeeName'] ?? '');
      $rejectedInspectorBranch = trim($_SESSION['Branch'] ?? '');
      $rejectedInspectionCount = 0;

      if (strtolower(trim($_SESSION['Role'] ?? '')) === 'super admin' || ($rejectedInspectorName !== '' && $rejectedInspectorBranch !== '')) {
        require_once __DIR__ . '/../backend/model/RejectedInspectionModel.php';
        $rejectedInspectionCount = getRejectedInspectionCountForSidebar(
          $rejectedInspectorName,
          $rejectedInspectorBranch
        );
      }
      ?>

      <li class="nav-item">
        <a class="nav-link" href="scan-QR-Code.php">
          <i class="fa-solid fa-qrcode"></i>
          Device Scan QR CODE
        </a>
      </li>
      <?php if (in_array(strtolower(trim($_SESSION['Role'] ?? '')), ['inspector', 'super admin'], true)): ?>


        <li class="nav-item">
          <a class="nav-link" href="my-inspections.php">
            <i class="fa-solid fa-magnifying-glass-chart"></i>
            Inspection Records
          </a>
        </li>

        <li class="nav-item">
          <a class="nav-link" href="inspector-rejected-inspection.php">
            <i class="fa-solid fa-file-circle-xmark"></i>
            <span>Rejected Inspection</span>
            <?php if ($rejectedInspectionCount > 0): ?>
              <span
                class="ms-2 d-inline-flex align-items-center justify-content-center bg-danger text-white fw-semibold"
                style="min-width: 1.25rem; height: 1.25rem; padding: 0 .25rem; border-radius: 999px; font-size: .65rem; line-height: 1;"
                aria-label="<?= $rejectedInspectionCount ?> rejected inspections">
                <?= $rejectedInspectionCount ?>
              </span>
            <?php endif; ?>
          </a>
        </li>
      <?php endif; ?>

    <?php endif; ?>


    <?php if (in_array(strtolower(trim($_SESSION['Role'] ?? '')), ['admin', 'super admin'], true)): ?>
      <li class="nav-item">
        <a class="nav-link" href="QR-generator.php">
          <i class="fa-solid fa-qrcode"></i>
          Print QR Code
        </a>
      </li>
    <?php endif; ?>

    <!-- Fire Extinguisher List -->
    <li class="nav-item">

      <!-- Parent -->
      <a
        class="nav-link d-flex align-items-center"
        data-bs-toggle="collapse"
        href="#fireExtinguisherMenu"
        role="button"
        aria-expanded="false"
        aria-controls="fireExtinguisherMenu">

        <i class="fa-solid fa-fire-extinguisher me-2"></i>

        <span>Fire Extinguisher</span>

        <i class="bi bi-chevron-down ms-auto submenu-chevron"></i>
      </a>


      <!-- Submenu -->
      <div
        class="collapse"
        id="fireExtinguisherMenu">

        <ul class="nav flex-column ms-3">

          <!-- Active Fire Extinguishers -->
          <li class="nav-item">
            <a class="nav-link" href="list-extinguisher.php">
              <i class="bi bi-fire me-2"></i>
              Active Fire Extinguishers
            </a>
          </li>


          <!-- Expiring Soon -->
          <li class="nav-item">
            <a class="nav-link" href="expiring-extinguisher.php">
              <i class="bi bi-hourglass-split me-2"></i>
              Expiry Extinguisher
            </a>
          </li>


          <!-- Archived -->
          <li class="nav-item">

            <a class="nav-link" href="archived-extinguisher.php">
              <i class="bi bi-trash3 me-2"></i>
              Archived Extinguisher
            </a>
          </li>
        </ul>
      </div>
    </li>
    <?php
    $currentStatus = $_GET['status'] ?? '';
    $pendingInspectionCount = 0;
    $sidebarRole = strtolower(trim($_SESSION['Role'] ?? ''));
    $approvalBranch = '';
    $approvalAllBranches = false;
    $approvalBranchParam = $_GET['branch'] ?? '';
    $approvalBranchParam = is_string($approvalBranchParam) ? $approvalBranchParam : '';

    $approvalBranches = [];
    if (in_array($sidebarRole, ['admin', 'super admin'], true)) {
      // Match admin-pending-inspections.php branch selection rules before counting.
      require_once __DIR__ . '/../backend/controller/DropdownController.php';
      foreach (getAllDropdownBranches() as $approvalBranchRow) {
        if (!empty($approvalBranchRow['value'])) {
          $approvalBranches[] = $approvalBranchRow['value'];
        }
      }
    }

    if ($sidebarRole === 'super admin') {
      if ($approvalBranchParam === 'all' || !in_array($approvalBranchParam, $approvalBranches, true)) {
        $approvalAllBranches = true;
      } else {
        $approvalBranch = $approvalBranchParam;
      }
    } elseif ($sidebarRole === 'admin') {
      if ($approvalBranchParam === 'all') {
        $approvalAllBranches = true;
      } elseif (in_array($approvalBranchParam, $approvalBranches, true)) {
        $approvalBranch = $approvalBranchParam;
      } else {
        $approvalBranch = trim($_SESSION['Branch'] ?? '');
      }
    } elseif ($sidebarRole === 'inspector') {
      $approvalBranch = trim($_SESSION['Branch'] ?? '');
    }

    if ($approvalAllBranches || $approvalBranch !== '') {
      require_once __DIR__ . '/../backend/model/TransactionsModel.php';
      $pendingInspectionCount = getPendingTransactionsInspectionCount(
        $approvalBranch,
        $approvalAllBranches ? 1 : 0
      );
    }

    ?>

    <!-- Chemical Spill Kit -->
    <li class="nav-item">

      <a class="nav-link" href="chemical-spill-kit-inventory.php">
        <i class="fa-solid fa-toolbox"></i>
        Chemical Spill Kit
      </a>
    </li>

    <li class="nav-item">
      <a class="nav-link" href="daily-reports.php">
        <i class="fa-solid fa-list-check"></i>
        Daily Inspection 
      </a>
    </li>




    <?php if (in_array(strtolower(trim($_SESSION['Role'] ?? '')), ['admin', 'super admin'], true)): ?>

      <li class="nav-item">
        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'monthly-inventory.php' ? 'active' : '' ?>" href="monthly-inventory.php">
          <i class="bi bi-box-seam me-2"></i>
          Monthly Inventory(in progress)
        </a>
      </li>

      <!-- Admin Pending Inspections -->
      <li class="nav-item">

        <a class="nav-link d-flex align-items-center" href="admin-pending-inspections.php">
          <i class="bi bi-clipboard-check me-2"></i>

          <span>Inspection Approvals</span>
          <?php if ($pendingInspectionCount > 0): ?>
            <span
              class="ms-auto d-inline-flex align-items-center justify-content-center bg-danger text-white fw-semibold"
              style="min-width: 1.25rem; height: 1.25rem; padding: 0 .25rem; border-radius: 999px; font-size: .65rem; line-height: 1;"
              aria-label="<?= $pendingInspectionCount ?> pending inspections">
              <?= $pendingInspectionCount ?>
            </span>
          <?php endif; ?>
        </a>
      </li>

      <!--  Annual Inspection Reports -->
      <li class="nav-item">

        <a class="nav-link" href="audit-reports.php">
          <i class="fa-solid fa-file-lines"></i>

          Annual Inspection Reports
        </a>
      </li>




    <?php endif; ?>


    <li class="nav-item">
      <a class="nav-link" href="fire-extinguisher-history.php">
        <i class="fa-solid fa-clock-rotate-left"></i>
        Fire Extinguisher History
      </a>
    </li>
    <?php if (in_array(strtolower(trim($_SESSION['Role'] ?? '')), ['super admin'], true)): ?>

      <!-- Maintenance -->
      <li class="nav-item">

        <a class="nav-link" href="maintenance.php">
          <i class="bi bi-tools me-2"></i>
          Maintenance

        </a>

      </li>
    <?php endif; ?>
    <!-- Development Only Menu Items -->
    <!-- Activity Log -->
    <li class="nav-item">

      <a class="nav-link" href="activity-log.php">
        <i class="fa-solid fa-user-pen me-2"></i>
        Activity Log
      </a>
    </li>





    <!-- end navigation -->
    <li class="nav-divider"></li>
    <li class="nav-title">Extras</li>
  </ul>
  <div class="sidebar-footer border-top d-none d-md-flex justify-content-center py-2">
    <small class="text-white">
      IMS · Equipment Management System
    </small>
  </div>
</div>