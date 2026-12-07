<div
  id="dailyInspectionSuccess"
  class="alert alert-success border-0 shadow-lg position-fixed start-50"
  role="status"
  aria-live="polite"
  aria-hidden="true"
  style="
    top: 25px;
    z-index: 9999;
    width: min(420px, calc(100% - 30px));
    border-radius: 14px;
    overflow: hidden;
    opacity: 0;
    transform: translate(-50%, -80px);
  ">
  <div class="d-flex align-items-center gap-3 p-2">
    <div
      class="d-flex align-items-center justify-content-center bg-success text-white rounded-circle flex-shrink-0"
      style="width: 42px; height: 42px;">
      <i class="bi bi-check-lg fs-5"></i>
    </div>

    <div class="flex-grow-1">
      <div class="fw-bold">Inspection Successful</div>
      <div class="small text-body-secondary">Inspection submitted successfully.</div>
    </div>
  </div>

  <div style="height: 4px; background: rgba(25, 135, 84, 0.15);">
    <div
      id="dailyInspectionSuccessProgress"
      style="height: 100%; width: 100%; background: #198754;"></div>
  </div>
</div>

<style>
  #dailyInspectionSuccess {
    transition:
      opacity 0.45s ease,
      transform 0.45s cubic-bezier(0.22, 1, 0.36, 1);
  }

  #dailyInspectionSuccessProgress {
    transition: width 0.05s linear;
  }
</style>
