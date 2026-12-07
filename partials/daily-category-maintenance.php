<section class="card border-primary-subtle shadow-sm rounded-4" id="daily-category-maintenance">
  <div class="card-body p-4 p-lg-5">
    <div class="d-flex flex-wrap justify-content-between gap-3 mb-4">
      <div><span class="text-primary small text-uppercase fw-semibold">Daily inspection</span>
        <h4 class="mb-1">Location inspection setup</h4>
        <p class="text-body-secondary mb-0">Set one Branch + Location QR, then add a category, parameters, and checklist items in one save.</p>
      </div>
    </div>
    <div id="daily-category-message" class="alert d-none" role="status" aria-live="polite"></div>
    <form id="daily-category-setup-form">
      <div class="row g-3">
        <div class="col-md-4"><label class="form-label" for="daily-setup-branch">Branch</label><select id="daily-setup-branch" name="branch" class="form-select" required>
            <option value="">Select branch</option>
          </select></div>
        <div class="col-md-4"><label class="form-label" for="daily-setup-category-select">Category action</label><select id="daily-setup-category-select" name="category_id" class="form-select" required disabled>
            <option value="">Select a branch first</option>
          </select>
          <div class="form-text">Choose an existing category to add parameters, or create a new category.</div>
        </div>
        <div class="col-md-4" id="daily-setup-new-category-wrap"><label class="form-label" for="daily-setup-category">Category name</label><input id="daily-setup-category" name="category" class="form-control" maxlength="100" placeholder="e.g. Fire Pump System"></div>
        <div class="col-md-4" id="daily-setup-location-wrap"><label class="form-label" for="daily-setup-location">Category location</label><input id="daily-setup-location" name="category_location" class="form-control" maxlength="255" value="Unspecified">
          <div class="form-text">Defaults to Unspecified for a new category.</div>
        </div>
        <div class="col-md-4" id="daily-setup-qr-wrap"><label class="form-label" for="daily-setup-qr">Location QR Code</label><input id="daily-setup-qr" name="qr_code" class="form-control" maxlength="64" placeholder="e.g. FP-001">
          <div class="form-text">Enter manually. Categories at this branch and location may share it.</div>
        </div>
      </div>
      <hr class="my-4">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
          <h5 class="mb-0">Parameters</h5>
          <p class="small text-body-secondary mb-0">Every parameter needs at least one complete checklist item. The location QR is shared.</p>
        </div><button type="button" class="btn btn-outline-primary" id="daily-add-setup-parameter"><i class="bi bi-plus-lg"></i> Add parameter</button>
      </div>
      <div id="daily-setup-parameters" class="vstack gap-3"></div>
      <div class="d-flex justify-content-end mt-4"><button id="daily-save-category-setup" class="btn btn-primary px-4"><i class="bi bi-check2-circle"></i> Save category configuration</button></div>
    </form>
  </div>
</section>