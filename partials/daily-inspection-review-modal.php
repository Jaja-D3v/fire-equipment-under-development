<div class="modal fade" id="dailyInspectionReviewModal" tabindex="-1" aria-labelledby="dailyInspectionReviewTitle" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <div>
          <h5 class="modal-title" id="dailyInspectionReviewTitle">Daily Inspection Review</h5>
          <div class="small text-body-secondary">Submitted checklist answers</div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div id="dailyReviewError" class="alert alert-danger d-none" role="alert"></div>
        <dl class="row small mb-4">
          <dt class="col-sm-3">Inspector</dt>
          <dd class="col-sm-9" id="dailyReviewInspector">—</dd>
          <dt class="col-sm-3">Branch</dt>
          <dd class="col-sm-9" id="dailyReviewBranch">—</dd>
          <dt class="col-sm-3">Location</dt>
          <dd class="col-sm-9" id="dailyReviewLocation">—</dd>
          <dt class="col-sm-3">Category</dt>
          <dd class="col-sm-9" id="dailyReviewCategory">—</dd>
          <dt class="col-sm-3">QR Code</dt>
          <dd class="col-sm-9" id="dailyReviewCode">—</dd>
          <dt class="col-sm-3">Inspection Date</dt>
          <dd class="col-sm-9" id="dailyReviewDate">—</dd>
          <dt class="col-sm-3">Status</dt>
          <dd class="col-sm-9" id="dailyReviewStatus">—</dd>
        </dl>
        <div id="dailyReviewChecklist"></div>
      </div>
      <div class="modal-footer">
        <div id="dailyReviewActions" class="me-auto d-none">
          <button type="button" class="btn btn-success" id="dailyReviewApprove"><i class="bi bi-check-lg me-1"></i>Approve</button>
          <button type="button" class="btn btn-outline-danger ms-1" id="dailyReviewReject"><i class="bi bi-x-lg me-1"></i>Reject</button>
        </div>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="dailyInspectionDecisionModal" tabindex="-1" aria-labelledby="dailyInspectionDecisionTitle" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="dailyInspectionDecisionTitle">Confirm Daily Inspection Decision</h5>
        <button type="button" class="btn-close" id="dailyDecisionClose" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div id="dailyDecisionError" class="alert alert-danger d-none" role="alert"></div>
        <p id="dailyDecisionMessage" class="mb-3"></p>
        <div class="bg-light rounded-3 p-3 small mb-3">
          <div><strong>Category:</strong> <span id="dailyDecisionCategory">—</span></div>
          <div><strong>Location:</strong> <span id="dailyDecisionLocation">—</span></div>
          <div><strong>Inspector:</strong> <span id="dailyDecisionInspector">—</span></div>
        </div>
        <div id="dailyDecisionReasonGroup" class="d-none">
          <label for="dailyDecisionReason" class="form-label fw-semibold">Rejection Reason</label>
          <textarea id="dailyDecisionReason" class="form-control" rows="4" maxlength="1000" placeholder="Explain why this Daily Inspection is being rejected."></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" id="dailyDecisionCancel" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn" id="dailyDecisionConfirm"></button>
      </div>
    </div>
  </div>
</div>

<div id="dailyInspectionEvaluationSuccess" class="alert alert-success border-0 shadow-lg position-fixed start-50 d-none" role="status" aria-live="polite" style="top:25px;z-index:9999;width:min(420px,calc(100% - 30px));border-radius:14px;overflow:hidden;transform:translateX(-50%)">
  <div class="d-flex align-items-center gap-3 p-2">
    <div class="d-flex align-items-center justify-content-center bg-success text-white rounded-circle flex-shrink-0" style="width:42px;height:42px;"><i class="bi bi-check-lg fs-5"></i></div>
    <div class="flex-grow-1">
      <div class="fw-bold" id="dailyEvaluationSuccessTitle">Daily Inspection Approved</div>
      <div class="small text-body-secondary" id="dailyEvaluationSuccessText"></div>
    </div>
  </div>
</div>
<style>
  /* =====================================================
   DAILY INSPECTION — iOS INSPIRED UI
   UI / UX REDESIGN ONLY
   ===================================================== */

  #dailyInspectionReviewModal,
  #dailyInspectionDecisionModal,
  #dailyInspectionEvaluationSuccess {
    --di-blue: #007aff;
    --di-green: #34c759;
    --di-red: #ff3b30;
    --di-surface: #ffffff;
    --di-background: #f2f2f7;
    --di-secondary: #f5f5f7;
    --di-text: #1c1c1e;
    --di-muted: #8e8e93;
    --di-border: rgba(60, 60, 67, 0.12);

    font-family: -apple-system, BlinkMacSystemFont,
      "SF Pro Display", "SF Pro Text",
      "Segoe UI", sans-serif;
    -webkit-font-smoothing: antialiased;
  }

  /* =====================================================
   MODAL CONTAINER
   ===================================================== */

  #dailyInspectionReviewModal .modal-dialog {
    max-width: 820px;
  }

  #dailyInspectionDecisionModal .modal-dialog {
    max-width: 450px;
  }

  #dailyInspectionReviewModal .modal-content,
  #dailyInspectionDecisionModal .modal-content {
    color: var(--di-text);
    background: var(--di-surface);
    border: 1px solid var(--di-border);
    border-radius: 24px;
    overflow: hidden;
    box-shadow:
      0 24px 80px rgba(0, 0, 0, 0.15),
      0 4px 16px rgba(0, 0, 0, 0.05);
  }

  /* Scoped glass backdrop */
  body:has(#dailyInspectionReviewModal.show) .modal-backdrop,
  body:has(#dailyInspectionDecisionModal.show) .modal-backdrop {
    background-color: #101018;
    backdrop-filter: blur(6px);
    -webkit-backdrop-filter: blur(6px);
  }

  body:has(#dailyInspectionReviewModal.show) .modal-backdrop.show,
  body:has(#dailyInspectionDecisionModal.show) .modal-backdrop.show {
    opacity: 0.45;
  }

  /* =====================================================
   MODAL HEADER
   ===================================================== */

  #dailyInspectionReviewModal .modal-header,
  #dailyInspectionDecisionModal .modal-header {
    padding: 24px 26px 20px;
    background: var(--di-surface);
    border-bottom: 1px solid var(--di-border);
    gap: 16px;
    flex-shrink: 0;
  }

  #dailyInspectionReviewModal .modal-title,
  #dailyInspectionDecisionModal .modal-title {
    font-size: 21px;
    font-weight: 700;
    letter-spacing: -0.65px;
    line-height: 1.35;
  }

  #dailyInspectionReviewModal .modal-header .small {
    margin-top: 5px;
    font-size: 13px;
    color: var(--di-muted) !important;
  }

  #dailyInspectionReviewModal .btn-close,
  #dailyInspectionDecisionModal .btn-close {
    flex-shrink: 0;
    width: 14px;
    height: 14px;
    padding: 10px;
    margin: 0 0 0 auto;
    border-radius: 50%;
    background-color: var(--di-background);
    background-size: 11px;
    opacity: 0.8;
    box-shadow: none;
    transition: background-color 0.2s, opacity 0.2s;
  }

  #dailyInspectionReviewModal .btn-close:hover,
  #dailyInspectionDecisionModal .btn-close:hover {
    opacity: 1;
    background-color: var(--di-border);
  }

  /* =====================================================
   MODAL BODY
   ===================================================== */

  #dailyInspectionReviewModal .modal-body,
  #dailyInspectionDecisionModal .modal-body {
    padding: 24px 26px;
    background: var(--di-background);
    overscroll-behavior: contain;
    scrollbar-width: thin;
    scrollbar-color: rgba(142, 142, 147, 0.4) transparent;
  }

  /* =====================================================
   INSPECTION INFORMATION
   ===================================================== */

  #dailyInspectionReviewModal dl.row {
    display: grid;
    grid-template-columns: minmax(120px, 0.8fr) minmax(0, 2fr);
    margin: 0 0 24px !important;
    padding: 4px 18px;
    background: var(--di-surface);
    border: 1px solid var(--di-border);
    border-radius: 17px;
    overflow: hidden;
  }

  #dailyInspectionReviewModal dl dt,
  #dailyInspectionReviewModal dl dd {
    width: 100%;
    min-width: 0;
    max-width: 100%;
    margin: 0;
    padding: 13px 0;
    font-size: 13px;
    line-height: 1.5;
    border-bottom: 1px solid var(--di-border);
  }

  #dailyInspectionReviewModal dl dt {
    color: var(--di-muted);
    font-weight: 500;
    padding-right: 14px;
  }

  #dailyInspectionReviewModal dl dd {
    color: var(--di-text);
    font-weight: 600;
    overflow-wrap: anywhere;
  }

  #dailyInspectionReviewModal dl dt:last-of-type,
  #dailyInspectionReviewModal dl dd:last-of-type {
    border-bottom: none;
  }

  /* QR code */
  #dailyReviewCode {
    font-variant-numeric: tabular-nums;
    letter-spacing: 0.3px;
  }

  /* Inspection status */
  #dailyReviewStatus .badge {
    padding: 7px 12px;
    border-radius: 30px;
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 0.2px;
    white-space: normal;
  }

  /* =====================================================
   DYNAMIC CHECKLIST CONTENT
   ===================================================== */

  #dailyReviewChecklist {
    min-width: 0;
    font-size: 14px;
    overflow-wrap: anywhere;
  }

  #dailyReviewChecklist:empty {
    display: none;
  }

  #dailyReviewChecklist .card,
  #dailyReviewChecklist .list-group {
    background: var(--di-surface);
    border: 1px solid var(--di-border);
    border-radius: 16px;
    overflow: hidden;
    box-shadow: none;
    margin-bottom: 14px;
  }

  #dailyReviewChecklist .card-header {
    padding: 14px 16px;
    background: var(--di-secondary);
    border-bottom: 1px solid var(--di-border);
    font-weight: 600;
    font-size: 14px;
  }

  #dailyReviewChecklist .card-body {
    padding: 16px;
  }

  #dailyReviewChecklist .list-group-item {
    padding: 14px 16px;
    background: var(--di-surface);
    color: var(--di-text);
    border-color: var(--di-border);
  }

  #dailyReviewChecklist .table-responsive {
    background: var(--di-surface);
    border: 1px solid var(--di-border);
    border-radius: 16px;
    margin-bottom: 16px;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
  }

  #dailyReviewChecklist .table {
    margin-bottom: 0;
    font-size: 13px;
    vertical-align: middle;
  }

  #dailyReviewChecklist .table th {
    padding: 13px 15px;
    background: var(--di-secondary);
    color: var(--di-muted);
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-color: var(--di-border);
  }

  #dailyReviewChecklist .table td {
    padding: 14px 15px;
    border-color: var(--di-border);
  }

  #dailyReviewChecklist .badge {
    border-radius: 30px;
    font-weight: 600;
    padding: 6px 11px;
  }

  #dailyReviewChecklist img {
    max-width: 100%;
    height: auto;
    border-radius: 12px;
  }

  /* =====================================================
   DECISION MODAL
   ===================================================== */

  #dailyDecisionMessage {
    font-size: 14px;
    line-height: 1.65;
    color: var(--di-text);
    overflow-wrap: anywhere;
  }

  #dailyInspectionDecisionModal .modal-body .bg-light {
    background: var(--di-surface) !important;
    border: 1px solid var(--di-border);
    border-radius: 16px !important;
    padding: 16px !important;
  }

  #dailyInspectionDecisionModal .modal-body .bg-light>div {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: 8px;
    padding: 11px 0;
    border-bottom: 1px solid var(--di-border);
    font-size: 13px;
    overflow-wrap: anywhere;
  }

  #dailyInspectionDecisionModal .modal-body .bg-light>div:first-child {
    padding-top: 0;
  }

  #dailyInspectionDecisionModal .modal-body .bg-light>div:last-child {
    padding-bottom: 0;
    border-bottom: 0;
  }

  #dailyInspectionDecisionModal .modal-body .bg-light strong {
    font-weight: 500;
    color: var(--di-muted);
  }

  #dailyInspectionDecisionModal .modal-body .bg-light span {
    font-weight: 600;
    min-width: 0;
    text-align: right;
  }

  /* =====================================================
   REJECTION REASON
   ===================================================== */

  #dailyDecisionReasonGroup .form-label {
    font-size: 13px;
    font-weight: 600 !important;
    margin-bottom: 9px;
  }

  #dailyDecisionReason {
    background: var(--di-surface);
    color: var(--di-text);
    border: 1px solid var(--di-border);
    border-radius: 14px;
    font-size: 14px;
    line-height: 1.6;
    padding: 14px;
    min-height: 120px;
    resize: vertical;
    box-shadow: none;
    transition: border-color 0.2s, box-shadow 0.2s;
  }

  #dailyDecisionReason:focus {
    border-color: var(--di-blue);
    box-shadow: 0 0 0 4px rgba(0, 122, 255, 0.1);
  }

  #dailyDecisionReason::placeholder {
    color: var(--di-muted);
    font-size: 13px;
  }

  /* =====================================================
   MODAL FOOTER
   ===================================================== */

  #dailyInspectionReviewModal .modal-footer,
  #dailyInspectionDecisionModal .modal-footer {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px;
    padding: 18px 26px;
    background: var(--di-surface);
    border-top: 1px solid var(--di-border);
    flex-shrink: 0;
  }

  #dailyInspectionReviewModal .modal-footer>*,
  #dailyInspectionDecisionModal .modal-footer>* {
    margin: 0;
  }

  #dailyReviewActions:not(.d-none) {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
  }

  /* =====================================================
   iOS STYLE BUTTONS
   ===================================================== */

  #dailyInspectionReviewModal .btn,
  #dailyInspectionDecisionModal .btn {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    gap: 4px;
    min-height: 44px;
    padding: 11px 19px;
    border: 1px solid transparent;
    border-radius: 12px;
    font-size: 13px;
    font-weight: 600;
    letter-spacing: -0.1px;
    box-shadow: none;
    transition:
      background-color 0.2s,
      transform 0.15s,
      opacity 0.2s;
  }

  #dailyInspectionReviewModal .btn:active,
  #dailyInspectionDecisionModal .btn:active {
    transform: scale(0.97);
  }

  /* Approve */
  #dailyReviewApprove,
  #dailyDecisionConfirm.btn-success {
    background: #248a3d;
    border-color: transparent;
    color: #ffffff;
  }

  #dailyReviewApprove:hover,
  #dailyDecisionConfirm.btn-success:hover {
    background: #1d7533;
  }

  /* Reject */
  #dailyReviewReject {
    margin-left: 0 !important;
    background: rgba(255, 59, 48, 0.09);
    border-color: transparent;
    color: #d92d20;
  }

  #dailyReviewReject:hover {
    background: rgba(255, 59, 48, 0.16);
  }

  /* Confirm rejection */
  #dailyDecisionConfirm.btn-danger {
    background: #e4352b;
    color: #ffffff;
  }

  #dailyDecisionConfirm.btn-danger:hover {
    background: #cc2d24;
  }

  /* Primary confirmation */
  #dailyDecisionConfirm.btn-primary {
    background: var(--di-blue);
    color: #ffffff;
  }

  /* Close and cancel */
  #dailyInspectionReviewModal .btn-secondary,
  #dailyInspectionDecisionModal .btn-secondary {
    background: var(--di-background);
    color: var(--di-text);
    border-color: transparent;
  }

  #dailyInspectionReviewModal .btn-secondary:hover,
  #dailyInspectionDecisionModal .btn-secondary:hover {
    background: var(--di-border);
  }

  /* Keyboard accessibility */
  #dailyInspectionReviewModal .btn:focus-visible,
  #dailyInspectionDecisionModal .btn:focus-visible,
  #dailyInspectionReviewModal .btn-close:focus-visible,
  #dailyInspectionDecisionModal .btn-close:focus-visible {
    outline: 3px solid rgba(0, 122, 255, 0.4);
    outline-offset: 3px;
  }

  /* =====================================================
   ERROR ALERT
   ===================================================== */

  #dailyReviewError,
  #dailyDecisionError {
    background: rgba(255, 59, 48, 0.09);
    color: #c62828;
    border: 1px solid rgba(255, 59, 48, 0.15);
    border-radius: 13px;
    padding: 13px 15px;
    font-size: 13px;
    line-height: 1.5;
    overflow-wrap: anywhere;
  }

  /* =====================================================
   iOS FLOATING SUCCESS NOTIFICATION
   ===================================================== */

  #dailyInspectionEvaluationSuccess {
    background: var(--di-surface) !important;
    color: var(--di-text) !important;
    border: 1px solid var(--di-border) !important;
    border-radius: 20px !important;
    padding: 12px 14px;
    box-shadow:
      0 12px 40px rgba(0, 0, 0, 0.12),
      0 2px 8px rgba(0, 0, 0, 0.06) !important;
    top: max(20px, env(safe-area-inset-top)) !important;
  }

  #dailyInspectionEvaluationSuccess:not(.d-none) {
    animation: diNotificationEnter 0.35s cubic-bezier(0.16, 1, 0.3, 1) both;
  }

  #dailyInspectionEvaluationSuccess .bg-success {
    background: rgba(52, 199, 89, 0.14) !important;
    color: #248a3d !important;
    width: 44px !important;
    height: 44px !important;
  }

  #dailyEvaluationSuccessTitle {
    font-size: 14px;
    font-weight: 700 !important;
    letter-spacing: -0.25px;
  }

  #dailyEvaluationSuccessText {
    margin-top: 3px;
    font-size: 12px;
    line-height: 1.5;
    color: var(--di-muted) !important;
    overflow-wrap: anywhere;
  }

  @keyframes diNotificationEnter {
    from {
      opacity: 0;
      transform: translate(-50%, -18px) scale(0.97);
    }

    to {
      opacity: 1;
      transform: translate(-50%, 0) scale(1);
    }
  }

  /* =====================================================
   TABLET RESPONSIVE
   ===================================================== */

  @media (min-width: 576px) and (max-width: 991.98px) {

    #dailyInspectionReviewModal .modal-dialog {
      max-width: calc(100% - 48px);
    }

    #dailyInspectionReviewModal .modal-header,
    #dailyInspectionReviewModal .modal-body,
    #dailyInspectionReviewModal .modal-footer {
      padding-left: 22px;
      padding-right: 22px;
    }
  }

  /* =====================================================
   MOBILE — iOS BOTTOM SHEET
   ===================================================== */

  @media (max-width: 575.98px) {

    #dailyInspectionReviewModal .modal-dialog,
    #dailyInspectionDecisionModal .modal-dialog {
      display: flex;
      align-items: flex-end;
      width: 100%;
      max-width: 100%;
      min-height: 100%;
      height: 100%;
      margin: 0;
    }

    #dailyInspectionReviewModal .modal-content,
    #dailyInspectionDecisionModal .modal-content {
      width: 100%;
      max-height: 94vh;
      max-height: 94dvh;
      border-radius: 26px 26px 0 0;
      border-bottom: 0;
    }

    #dailyInspectionReviewModal.fade .modal-dialog,
    #dailyInspectionDecisionModal.fade .modal-dialog {
      transform: translateY(100%);
      transition: transform 0.32s cubic-bezier(0.16, 1, 0.3, 1);
    }

    #dailyInspectionReviewModal.show .modal-dialog,
    #dailyInspectionDecisionModal.show .modal-dialog {
      transform: translateY(0);
    }

    /* Decorative iOS sheet handle */
    #dailyInspectionReviewModal .modal-header::before,
    #dailyInspectionDecisionModal .modal-header::before {
      content: "";
      position: absolute;
      top: 9px;
      left: 50%;
      transform: translateX(-50%);
      width: 36px;
      height: 5px;
      border-radius: 10px;
      background: var(--di-muted);
      opacity: 0.45;
    }

    #dailyInspectionReviewModal .modal-header,
    #dailyInspectionDecisionModal .modal-header {
      position: relative;
      padding: 28px 18px 17px;
    }

    #dailyInspectionReviewModal .modal-title,
    #dailyInspectionDecisionModal .modal-title {
      font-size: 19px;
    }

    #dailyInspectionReviewModal .modal-body,
    #dailyInspectionDecisionModal .modal-body {
      min-height: 0;
      padding: 16px;
      overflow-y: auto;
    }

    #dailyInspectionReviewModal dl.row {
      grid-template-columns: minmax(90px, 1fr) minmax(0, 1.5fr);
      padding: 2px 14px;
      border-radius: 15px;
    }

    #dailyInspectionReviewModal dl dt,
    #dailyInspectionReviewModal dl dd {
      padding-top: 12px;
      padding-bottom: 12px;
      font-size: 12px;
    }

    #dailyInspectionReviewModal .modal-footer,
    #dailyInspectionDecisionModal .modal-footer {
      padding: 14px 16px;
      padding-bottom: calc(14px + env(safe-area-inset-bottom, 0px));
      gap: 10px;
    }

    #dailyReviewActions:not(.d-none) {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      width: 100%;
      gap: 10px;
      margin-right: 0 !important;
    }

    #dailyInspectionReviewModal .modal-footer>.btn-secondary {
      width: 100%;
    }

    #dailyInspectionDecisionModal .modal-footer>.btn {
      flex: 1 1 0;
      min-width: 0;
    }

    #dailyInspectionReviewModal .btn,
    #dailyInspectionDecisionModal .btn {
      min-height: 48px;
      padding: 12px 14px;
      font-size: 14px;
      border-radius: 13px;
    }

    #dailyDecisionReason {
      font-size: 16px;
    }

    #dailyReviewChecklist .table {
      font-size: 12px;
    }

    #dailyReviewChecklist .table th,
    #dailyReviewChecklist .table td {
      padding: 11px 12px;
    }

    #dailyInspectionEvaluationSuccess {
      width: calc(100% - 24px) !important;
      max-width: 420px;
      border-radius: 18px !important;
    }
  }

  /* =====================================================
   BOOTSTRAP DARK MODE COMPATIBILITY
   ===================================================== */

  [data-bs-theme="dark"] #dailyInspectionReviewModal,
  [data-bs-theme="dark"] #dailyInspectionDecisionModal,
  [data-bs-theme="dark"] #dailyInspectionEvaluationSuccess {
    --di-surface: #1c1c1e;
    --di-background: #101012;
    --di-secondary: #2c2c2e;
    --di-text: #f5f5f7;
    --di-muted: #aeaeb2;
    --di-border: rgba(255, 255, 255, 0.12);
  }

  [data-bs-theme="dark"] #dailyReviewReject,
  [data-bs-theme="dark"] #dailyReviewError,
  [data-bs-theme="dark"] #dailyDecisionError {
    color: #ff6961;
  }

  [data-bs-theme="dark"] #dailyInspectionEvaluationSuccess .bg-success {
    color: #34c759 !important;
  }

  /* Compact typography for the Daily Inspection review workflow. */
  #dailyInspectionReviewModal .modal-title,
  #dailyInspectionDecisionModal .modal-title {
    font-size: 19px;
  }

  #dailyInspectionReviewModal .modal-header .small,
  #dailyInspectionReviewModal dl dt,
  #dailyInspectionReviewModal dl dd,
  #dailyInspectionDecisionModal .modal-body .bg-light>div,
  #dailyDecisionReasonGroup .form-label,
  #dailyReviewError,
  #dailyDecisionError {
    font-size: 12px;
  }

  #dailyReviewStatus .badge,
  #dailyReviewChecklist .table th,
  #dailyReviewChecklist .badge {
    font-size: 10px;
  }

  #dailyReviewChecklist,
  #dailyReviewChecklist .card-header,
  #dailyDecisionMessage,
  #dailyDecisionReason,
  #dailyInspectionEvaluationSuccess #dailyEvaluationSuccessTitle {
    font-size: 13px;
  }

  #dailyReviewChecklist .table,
  #dailyReviewChecklist .list-group-item,
  #dailyReviewChecklist .small,
  #dailyInspectionReviewModal .btn,
  #dailyInspectionDecisionModal .btn,
  #dailyDecisionReason::placeholder {
    font-size: 12px;
  }

  #dailyInspectionEvaluationSuccess #dailyEvaluationSuccessText {
    font-size: 11px;
  }

  /* =====================================================
   REDUCED MOTION ACCESSIBILITY
   ===================================================== */

  @media (prefers-reduced-motion: reduce) {

    #dailyInspectionReviewModal .modal-dialog,
    #dailyInspectionDecisionModal .modal-dialog,
    #dailyInspectionReviewModal .btn,
    #dailyInspectionDecisionModal .btn,
    #dailyInspectionEvaluationSuccess {
      animation: none !important;
      transition: none !important;
    }
  }
</style>
