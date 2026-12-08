<template id="dailyReportsRemoveNwTemplate">
  <div class="modal fade" id="dailyReportsRemoveNwModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Remove No Work?</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div id="dailyReportsRemoveNwError" class="alert alert-danger d-none"></div>
          <p>Removing this schedule will return the date to its normal inspection status.</p>
          <dl class="small mb-0">
            <dt>Inspection form</dt>
            <dd id="dailyReportsRemoveNwForm"></dd>
            <dt>Branch / Location</dt>
            <dd id="dailyReportsRemoveNwScope"></dd>
            <dt>Scheduled date</dt>
            <dd id="dailyReportsRemoveNwDate"></dd>
            <dt>Reason</dt>
            <dd id="dailyReportsRemoveNwReason"></dd>
          </dl>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="button" id="dailyReportsRemoveNwConfirm" class="btn btn-danger">Confirm Removal</button>
        </div>
      </div>
    </div>
  </div>
</template>