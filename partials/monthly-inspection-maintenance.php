<section class="monthly-maintenance" id="monthly-inspection-maintenance">
  <div class="monthly-maintenance-heading">
    <div>
      <span class="monthly-eyebrow">Monthly inspection</span>
      <h4>Inspection form maintenance</h4>
      <p>Register forms by category and branch, then maintain their checkpoints.</p>
    </div>
    <button type="button" class="btn btn-primary" id="monthly-add-form"><i class="bi bi-plus-lg me-1"></i>Add inspection form</button>
  </div>
  <div id="monthly-maintenance-message" class="alert d-none mb-3" role="status" aria-live="polite"></div>
  <div class="monthly-grid">
    <article class="monthly-card">
      <div class="monthly-card-title"><div><h5>Registered forms</h5><p>Each Category + Branch pair is unique.</p></div></div>
      <div class="table-responsive monthly-table-wrap"><table class="table align-middle mb-0"><thead><tr><th>Category</th><th>Branch</th><th class="text-end">Actions</th></tr></thead><tbody id="monthly-forms-list"></tbody></table></div>
      <div id="monthly-forms-empty" class="monthly-empty d-none"><i class="bi bi-clipboard2-plus"></i><p>No inspection forms registered yet.</p><button type="button" class="btn btn-sm btn-primary monthly-add-form-trigger">Add the first form</button></div>
    </article>
    <article class="monthly-card">
      <div class="monthly-card-title"><div><h5>Checkpoint maintenance</h5><p>Select a registered form to manage its checkpoints.</p></div><button type="button" class="btn btn-outline-primary btn-sm" id="monthly-add-checkpoint" disabled><i class="bi bi-plus-lg me-1"></i>Add checkpoint</button></div>
      <label class="form-label" for="monthly-form-select">Inspection form</label>
      <select class="form-select mb-3" id="monthly-form-select"><option value="">Select an inspection form</option></select>
      <div id="monthly-selected-form" class="monthly-selected-form d-none"></div>
      <div class="table-responsive monthly-table-wrap"><table class="table align-middle mb-0"><thead><tr><th>Checkpoint</th><th class="text-end">Actions</th></tr></thead><tbody id="monthly-checkpoints-list"></tbody></table></div>
      <div id="monthly-checkpoints-empty" class="monthly-empty"><i class="bi bi-list-check"></i><p>Select an inspection form to view its checkpoints.</p><button type="button" class="btn btn-sm btn-primary d-none" id="monthly-add-first-checkpoint">Add the first checkpoint</button></div>
    </article>
  </div>
</section>

<div class="modal fade" id="monthly-form-modal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><form class="modal-content" id="monthly-form-form"><div class="modal-header"><h5 class="modal-title" id="monthly-form-modal-title">Add inspection form</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><input type="hidden" name="id" id="monthly-form-id"><div class="mb-3"><label class="form-label" for="monthly-form-category">Category</label><input class="form-control" name="category" id="monthly-form-category" maxlength="255" required placeholder="e.g. Fire Pump"></div><div><label class="form-label" for="monthly-form-branch">Branch</label><input class="form-control" name="branch" id="monthly-form-branch" maxlength="100" required placeholder="e.g. Laguna"></div></div><div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" id="monthly-form-save">Save form</button></div></form></div></div>
<div class="modal fade" id="monthly-checkpoint-modal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><form class="modal-content" id="monthly-checkpoint-form"><div class="modal-header"><h5 class="modal-title" id="monthly-checkpoint-modal-title">Add checkpoint</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><input type="hidden" name="id" id="monthly-checkpoint-id"><p class="small text-body-secondary mb-3" id="monthly-checkpoint-form-label"></p><div><label class="form-label" for="monthly-checkpoint-value">Checkpoint</label><input class="form-control" name="checkpoint" id="monthly-checkpoint-value" maxlength="255" required placeholder="Describe what must be checked"></div></div><div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" id="monthly-checkpoint-save">Save checkpoint</button></div></form></div></div>
