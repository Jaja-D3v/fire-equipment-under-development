<!-- =====================================================
     DAILY INSPECTION LOCATION SELECTION MODAL
===================================================== -->
<div class="modal fade" id="dailyInspectionSelectionModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered daily-selection-dialog">
    <div class="modal-content daily-selection-modal">

      <div class="modal-header daily-selection-header">
        <div class="d-flex align-items-center gap-3">
          <div class="daily-selection-icon">
            <svg viewBox="0 0 24 24" aria-hidden="true">
              <path d="M12 2.5 19 5v6c0 5-3.2 8.4-7 10.5C8.2 19.4 5 16 5 11V5l7-2.5Z" />
              <path d="m9 12 2 2 4-4" />
            </svg>
          </div>
          <div>
            <h5 class="modal-title">Choose Inspection Location</h5>
            <p>Select the correct branch and location to continue.</p>
          </div>
        </div>

        <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body p-4" id="dailyInspectionSelectionBody"></div>

    </div>
  </div>
</div>


<!-- =====================================================
     DAILY INSPECTION CHECKLIST MODAL
===================================================== -->
<div class="modal fade" id="dailyInspectionChecklistModal" tabindex="-1" aria-hidden="true">

  <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable daily-inspection-dialog">

    <form class="modal-content daily-inspection-modal" id="dailyInspectionForm">

      <!-- HEADER -->
      <div class="modal-header daily-inspection-header">

        <div class="daily-header-content">

          <div class="daily-header-icon">
            <svg viewBox="0 0 24 24" aria-hidden="true">
              <path d="M12 2.5 19 5v6c0 5-3.2 8.4-7 10.5C8.2 19.4 5 16 5 11V5l7-2.5Z" />
              <path d="m9 12 2 2 4-4" />
            </svg>
          </div>

          <div>
            <h4 class="modal-title">Daily Inspection</h4>
            <p>Inspect and verify the condition of the equipment.</p>
          </div>

        </div>

        <button
          class="btn-close btn-close-white"
          type="button"
          data-bs-dismiss="modal"
          aria-label="Close">
        </button>

      </div>


      <!-- MODAL BODY -->
      <div class="modal-body daily-inspection-body">

        <!-- ERROR MESSAGE -->
        <div id="dailyInspectionError" class="alert alert-danger d-none rounded-3"></div>
        <div id="dailyInspectionDraftStatus" class="daily-draft-status d-none" role="status" aria-live="polite"></div>


        <!-- INSPECTION INFORMATION -->
        <section class="daily-inspection-info">

          <!-- Inspector -->
          <div class="daily-info-item">

            <div class="daily-info-icon">
              <svg viewBox="0 0 24 24" aria-hidden="true">
                <circle cx="12" cy="8" r="4" />
                <path d="M4 21c0-4.2 3.3-7 8-7s8 2.8 8 7" />
              </svg>
            </div>

            <div class="daily-info-content">
              <span>Inspector</span>
              <strong id="dailyInspectionInspector"></strong>
            </div>

          </div>


          <!-- Branch -->
          <div class="daily-info-item">

            <div class="daily-info-icon">
              <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M4 21V4h16v17" />
                <path d="M8 8h2m4 0h2M8 12h2m4 0h2M8 16h2m4 0h2" />
                <path d="M2 21h20" />
              </svg>
            </div>

            <div class="daily-info-content">
              <span>Branch</span>
              <strong id="dailyInspectionBranch"></strong>
            </div>

          </div>


          <!-- Location -->
          <div class="daily-info-item">

            <div class="daily-info-icon">
              <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z" />
                <circle cx="12" cy="10" r="2.5" />
              </svg>
            </div>

            <div class="daily-info-content">
              <span>Location</span>
              <strong id="dailyInspectionLocation"></strong>
            </div>

          </div>


          <!-- QR Code -->
          <div class="daily-info-item">

            <div class="daily-info-icon">
              <svg viewBox="0 0 24 24" aria-hidden="true">
                <rect x="3" y="3" width="7" height="7" rx="1" />
                <rect x="14" y="3" width="7" height="7" rx="1" />
                <rect x="3" y="14" width="7" height="7" rx="1" />
                <path d="M14 14h3v3h-3zm5 0h2m-7 5h3m2-2v4m3-2h-2" />
                <path d="M5 5h3v3H5zm11 0h3v3h-3zM5 16h3v3H5z" />
              </svg>
            </div>

            <div class="daily-info-content">
              <span>QR Code</span>
              <strong id="dailyInspectionCode"></strong>
            </div>

          </div>


          <!-- Date -->
          <div class="daily-info-item">

            <div class="daily-info-icon">
              <svg viewBox="0 0 24 24" aria-hidden="true">
                <rect x="3" y="5" width="18" height="16" rx="2" />
                <path d="M7 2v6m10-6v6M3 10h18" />
                <path d="M7 14h2m3 0h2m3 0h1M7 17h2m3 0h2" />
              </svg>
            </div>

            <div class="daily-info-content">
              <span>Inspection Date</span>
              <strong id="dailyInspectionDate"></strong>
            </div>

          </div>

        </section>


        <!-- CHECKLIST TITLE -->
        <div class="daily-checklist-heading">

          <div class="daily-checklist-heading-icon">
            <svg viewBox="0 0 24 24" aria-hidden="true">
              <rect x="3" y="3" width="18" height="18" rx="3" />
              <path d="m7 8 1.5 1.5L11 7m2 2h4M7 15l1.5 1.5L11 14m2 2h4" />
            </svg>
          </div>

          <div>
            <h5>Inspection Checklist</h5>
            <p>Review each parameter and check its corresponding items.</p>
          </div>

        </div>


        <!-- DYNAMIC CATEGORY / PARAMETER / CHECKLIST -->
        <div id="dailyInspectionChecklist" class="daily-inspection-checklist"></div>

      </div>


      <!-- FOOTER -->
      <div class="modal-footer daily-inspection-footer">

        <div class="daily-footer-note">

          <svg viewBox="0 0 24 24" aria-hidden="true">
            <circle cx="12" cy="12" r="9" />
            <path d="M12 11v5m0-8h.01" />
          </svg>

          <span>Please ensure all items are checked before submitting.</span>

        </div>


        <div class="daily-footer-actions">

          <button
            class="btn daily-cancel-btn"
            type="button"
            data-bs-dismiss="modal">
            Cancel
          </button>

          <button
            id="dailyInspectionSubmit"
            class="btn daily-submit-btn"
            type="submit">

            <svg viewBox="0 0 24 24" aria-hidden="true">
              <path d="m5 12 5 5L20 7" />
            </svg>

            Submit Inspection
          </button>

        </div>

      </div>

    </form>

  </div>
</div>


<!-- =====================================================
     DAILY INSPECTION DESIGN
     No external icon libraries required
===================================================== -->
<style>
  #dailyInspectionChecklistModal {
    --daily-blue: #1769ed;
    --daily-blue-dark: #1054ce;
    --daily-blue-soft: #edf4ff;
    --daily-border: #e2eaf6;
    --daily-text: #172b4d;
    --daily-muted: #74839a;
  }


  /* BASE MODAL */

  .daily-inspection-dialog {
    width: calc(100% - 32px);
    max-width: 1250px;
    margin: 16px auto;
  }

  .daily-inspection-modal {
    height: 92vh;
    height: 92dvh;
    min-height: 400px;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    border: 1px solid #e5ecf7 !important;
    border-radius: 22px !important;
    background: #fff;
    box-shadow: 0 25px 70px rgba(20, 45, 90, .20);
  }


  /* SVG ICONS */

  .daily-inspection-modal svg,
  .daily-selection-modal svg {
    width: 22px;
    height: 22px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
    display: block;
    flex-shrink: 0;
  }


  /* HEADER */

  .daily-inspection-header {
    flex: 0 0 auto;
    min-height: 94px;
    padding: 18px 26px !important;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    color: white;
    border: 0 !important;
    background: linear-gradient(115deg, #1264e8, #287cf5 65%, #4b91fa);
  }

  .daily-header-content {
    display: flex;
    align-items: center;
    gap: 16px;
    min-width: 0;
  }

  .daily-header-icon {
    width: 52px;
    height: 52px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    color: white;
    background: rgba(255, 255, 255, .16);
    border: 1px solid rgba(255, 255, 255, .24);
    border-radius: 14px;
  }

  .daily-header-icon svg {
    width: 30px;
    height: 30px;
  }

  .daily-inspection-header .modal-title {
    color: white;
    font-size: 1.3rem;
    font-weight: 750;
    letter-spacing: -.4px;
  }

  .daily-inspection-header p {
    margin: 0;
    color: rgba(255, 255, 255, .87);
    font-size: .85rem;
  }


  /* BODY AND SCROLL */

  .daily-inspection-body {
    flex: 1 1 auto;
    min-height: 0;
    overflow-y: auto;
    overflow-x: hidden;
    padding: 22px 26px !important;
    background: #fff;
    overscroll-behavior: contain;
  }


  /* INFORMATION PANEL */

  .daily-inspection-info {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    padding: 13px 8px;
    margin-bottom: 25px;
    border: 1px solid #dce8ff;
    border-radius: 16px;
    background: linear-gradient(110deg, #f0f6ff, #e8f0ff);
  }

  .daily-info-item {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 0;
    padding: 7px 12px;
    border-right: 1px solid #ccdcfa;
  }

  .daily-info-item:last-child {
    border-right: 0;
  }

  .daily-info-icon {
    width: 39px;
    height: 39px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    color: #1769ed;
    background: #dceaff;
    border-radius: 11px;
  }

  .daily-info-icon svg {
    width: 21px;
    height: 21px;
  }

  .daily-info-content {
    display: flex;
    flex-direction: column;
    gap: 4px;
    min-width: 0;
  }

  .daily-info-content span {
    color: #687d9d;
    font-size: .73rem;
  }

  .daily-info-content strong {
    color: #172e55;
    font-size: .86rem;
    font-weight: 700;
    overflow-wrap: anywhere;
  }


  /* CHECKLIST HEADING */

  .daily-checklist-heading {
    display: flex;
    align-items: center;
    gap: 12px;
    padding-bottom: 15px;
    margin-bottom: 18px;
    border-bottom: 1px solid #e6edf7;
  }

  .daily-checklist-heading-icon {
    width: 40px;
    height: 40px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    color: #1769ed;
    background: #e8f1ff;
    border-radius: 11px;
  }

  .daily-checklist-heading-icon svg {
    width: 23px;
    height: 23px;
  }

  .daily-checklist-heading h5 {
    margin: 0 0 3px;
    color: #145ed8;
    font-size: 1rem;
    font-weight: 750;
  }

  .daily-checklist-heading p {
    margin: 0;
    color: #74839a;
    font-size: .78rem;
  }


  /* DYNAMIC CHECKLIST */

  .daily-inspection-checklist {
    display: flex;
    flex-direction: column;
    gap: 20px;
    min-width: 0;
  }


  /* CATEGORY */

  .daily-category-section {
    min-width: 0;
    padding: 16px !important;
    background: #f5f8ff !important;
    border: 1px solid #dce7fa !important;
    border-radius: 16px !important;
    box-shadow: 0 3px 12px rgba(20, 55, 110, .045);
  }


  /* PARAMETER CARD */

  .daily-parameter-card {
    min-width: 0;
    overflow: hidden;
    margin-bottom: 15px;
    background: #fff !important;
    border: 1px solid #dce7f7 !important;
    border-radius: 14px !important;
    box-shadow: 0 3px 10px rgba(20, 55, 110, .05) !important;
  }

  .daily-parameter-card:last-child {
    margin-bottom: 0;
  }


  /* PARAMETER HEADER */

  .daily-parameter-card-header {
    display: flex;
    align-items: center;
    gap: 11px;
    min-width: 0;
    padding: 13px 15px;
    color: #173b75;
    background: linear-gradient(100deg, #eaf2ff, #f7faff);
    border-bottom: 1px solid #dce8fa !important;
  }

  .daily-parameter-card-header h6,
  .daily-parameter-card-header strong {
    margin: 0;
    color: #173b75;
    font-size: .94rem;
    font-weight: 750;
  }

  .daily-parameter-number {
    width: 31px;
    height: 31px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    color: #145ed8;
    background: #dceaff;
    border-radius: 9px;
    font-weight: 800;
  }


  /* CHECKLIST ROW */

  .daily-checklist-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    min-width: 0;
    padding: 13px 15px !important;
    margin: 0 !important;
    background: white;
    border-bottom: 1px solid #edf1f7 !important;
  }

  .daily-checklist-row:last-child {
    border-bottom: 0 !important;
  }

  .daily-checklist-row>div:first-child {
    flex: 1 1 auto;
    min-width: 0;
    overflow-wrap: anywhere;
  }

  .daily-checklist-row .btn-group {
    display: flex;
    flex-shrink: 0;
    gap: 5px;
  }

  .daily-checklist-row .btn {
    min-width: 82px;
    border-radius: 9px !important;
    font-size: .79rem;
    font-weight: 600;
  }

  .daily-checklist-row.is-unanswered {
    border-color: #f59e0b !important;
    background: #fffbeb;
  }

  .daily-draft-status {
    margin: -8px 0 14px;
    color: #687d9d;
    font-size: .74rem;
    font-weight: 600;
    text-align: right;
  }


  /* FOOTER */

  .daily-inspection-footer {
    flex: 0 0 auto;
    min-height: 76px;
    padding: 12px 24px !important;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    border-top: 1px solid #dfebff !important;
    background: linear-gradient(110deg, #f0f6ff, #e8f0ff);
  }

  .daily-footer-note {
    display: flex;
    align-items: center;
    gap: 9px;
    color: #2162cf;
    font-size: .82rem;
    font-weight: 500;
  }

  .daily-footer-note svg {
    width: 21px;
    height: 21px;
  }

  .daily-footer-actions {
    display: flex;
    align-items: center;
    gap: 10px;
  }

  .daily-cancel-btn,
  .daily-submit-btn {
    min-height: 43px;
    padding: 9px 20px !important;
    border-radius: 10px !important;
    font-size: .84rem;
    font-weight: 650;
  }

  .daily-cancel-btn {
    color: #344767;
    background: #fff;
    border: 1px solid #dbe4f1;
  }

  .daily-submit-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: white;
    background: linear-gradient(120deg, #1769ed, #347ff5);
    border: 0;
    box-shadow: 0 4px 12px rgba(23, 105, 237, .2);
  }

  .daily-submit-btn:hover {
    color: white;
    background: #1056d0;
  }

  .daily-submit-btn svg {
    width: 19px;
    height: 19px;
  }


  /* LOCATION SELECTION */

  .daily-selection-dialog {
    width: calc(100% - 30px);
    max-width: 520px;
  }

  .daily-selection-modal {
    overflow: hidden;
    border: 1px solid #e4ecf8 !important;
    border-radius: 18px !important;
    box-shadow: 0 20px 60px rgba(20, 45, 90, .2);
  }

  .daily-selection-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 19px 22px !important;
    background: linear-gradient(120deg, #edf4ff, #f8fbff);
    border-bottom: 1px solid #e4edfb !important;
  }

  .daily-selection-icon {
    width: 43px;
    height: 43px;
    display: grid;
    place-items: center;
    flex-shrink: 0;
    color: #1769ed;
    background: #dceaff;
    border-radius: 11px;
  }

  .daily-selection-icon svg {
    width: 25px;
    height: 25px;
  }

  .daily-selection-header h5 {
    margin: 0 0 4px;
    color: #173b75;
    font-size: 1rem;
    font-weight: 750;
  }

  .daily-selection-header p {
    margin: 0;
    color: #718096;
    font-size: .76rem;
  }


  /* TABLET */

  @media (max-width: 991.98px) {

    .daily-inspection-dialog {
      width: calc(100% - 24px);
      margin: 12px auto;
    }

    .daily-inspection-modal {
      height: 94vh;
      height: 94dvh;
    }

    .daily-inspection-info {
      grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    .daily-info-item {
      border-right: 0;
      padding: 10px;
    }

    .daily-info-item:nth-child(3n+1),
    .daily-info-item:nth-child(3n+2) {
      border-right: 1px solid #ccdcfa;
    }

    .daily-info-item:nth-child(n+4) {
      border-top: 1px solid #ccdcfa;
    }

  }


  /* SMALL TABLET AND LARGE MOBILE */

  @media (max-width: 767.98px) {

    .daily-inspection-info {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .daily-info-item {
      border-right: 0 !important;
      border-top: 0 !important;
      border-bottom: 1px solid #ccdcfa;
    }

    .daily-info-item:nth-child(odd) {
      border-right: 1px solid #ccdcfa !important;
    }

    .daily-info-item:last-child {
      border-bottom: 0;
    }

    .daily-info-item:nth-last-child(2):nth-child(odd) {
      border-bottom: 0;
    }

    .daily-checklist-row {
      align-items: flex-start;
      flex-direction: column;
    }

    .daily-checklist-row .btn-group {
      width: 100%;
    }

    .daily-checklist-row .btn {
      flex: 1 1 0;
    }

  }


  /* MOBILE */

  @media (max-width: 575.98px) {

    .daily-inspection-dialog {
      width: 100%;
      max-width: none;
      height: 100%;
      margin: 0;
    }

    .daily-inspection-modal {
      height: 100vh;
      height: 100dvh;
      min-height: 0;
      border-radius: 0 !important;
    }

    .daily-inspection-header {
      min-height: 76px;
      padding: 12px 15px !important;
    }

    .daily-header-content {
      gap: 11px;
    }

    .daily-header-icon {
      width: 42px;
      height: 42px;
    }

    .daily-header-icon svg {
      width: 25px;
      height: 25px;
    }

    .daily-inspection-header .modal-title {
      font-size: 1.05rem;
    }

    .daily-inspection-header p {
      font-size: .72rem;
    }

    .daily-inspection-body {
      padding: 14px !important;
    }

    .daily-inspection-info {
      padding: 7px;
      margin-bottom: 20px;
    }

    .daily-info-item {
      gap: 8px;
      padding: 10px 6px;
    }

    .daily-info-icon {
      width: 31px;
      height: 31px;
    }

    .daily-info-icon svg {
      width: 18px;
      height: 18px;
    }

    .daily-info-content span {
      font-size: .67rem;
    }

    .daily-info-content strong {
      font-size: .77rem;
    }

    .daily-checklist-heading {
      gap: 10px;
    }

    .daily-checklist-heading-icon {
      width: 36px;
      height: 36px;
    }

    .daily-checklist-heading h5 {
      font-size: .92rem;
    }

    .daily-checklist-heading p {
      font-size: .7rem;
    }

    .daily-inspection-checklist {
      gap: 14px;
    }

    .daily-category-section {
      padding: 10px !important;
      border-radius: 13px !important;
    }

    .daily-parameter-card {
      border-radius: 11px !important;
    }

    .daily-parameter-card-header {
      padding: 11px;
      gap: 9px;
    }

    .daily-parameter-card-header h6,
    .daily-parameter-card-header strong {
      font-size: .85rem;
    }

    .daily-checklist-row {
      padding: 12px 10px !important;
      gap: 10px;
    }

    .daily-checklist-row .btn-group {
      width: 100%;
      gap: 5px;
    }

    .daily-checklist-row .btn {
      min-width: 0;
      padding: 8px 3px;
      font-size: .73rem;
      white-space: nowrap;
    }

    .daily-inspection-footer {
      padding: 10px 13px !important;
      flex-direction: column;
      align-items: stretch;
      gap: 9px;
    }

    .daily-footer-note {
      font-size: .72rem;
    }

    .daily-footer-note svg {
      width: 18px;
      height: 18px;
    }

    .daily-footer-actions {
      display: grid;
      grid-template-columns: .8fr 1.4fr;
      width: 100%;
      gap: 8px;
    }

    .daily-cancel-btn,
    .daily-submit-btn {
      width: 100%;
      min-height: 41px;
      padding: 8px 6px !important;
      font-size: .76rem;
    }

  }


  /* EXTRA SMALL PHONES */

  @media (max-width: 360px) {

    .daily-inspection-info {
      grid-template-columns: 1fr;
    }

    .daily-info-item,
    .daily-info-item:nth-child(odd) {
      border-right: 0 !important;
      border-bottom: 1px solid #ccdcfa;
    }

    .daily-info-item:last-child {
      border-bottom: 0;
    }

    .daily-info-icon {
      width: 29px;
      height: 29px;
    }

    .daily-inspection-header .modal-title {
      font-size: .96rem;
    }

    .daily-inspection-header p {
      font-size: .67rem;
    }

    .daily-footer-actions {
      grid-template-columns: 1fr 1.3fr;
    }

    .daily-submit-btn {
      font-size: .7rem;
    }

  }
</style>
