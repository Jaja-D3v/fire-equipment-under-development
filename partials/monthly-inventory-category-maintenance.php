<section id="monthly-inventory-category-maintenance" class="monthly-maintenance">
  <div class="monthly-maintenance-heading">
    <div><span class="monthly-eyebrow">Monthly inventory</span>
      <h4>Inventory category maintenance</h4>
      <p>Register and update the categories used by Monthly Inventory.</p>
    </div><button class="btn btn-primary" id="monthly-category-add" type="button"><i class="bi bi-plus-lg me-1"></i>Add inventory category</button>
  </div>
  <div id="monthly-category-maintenance-message" class="alert d-none" role="status"></div>
  <div class="monthly-card">
    <div class="monthly-card-title">
      <div>
        <h5>Registered categories</h5>
        <p>Each Category + Branch combination is unique.</p>
      </div>
    </div>
    <div class="table-responsive monthly-table-wrap">
      <table class="table align-middle mb-0">
        <thead>
          <tr>
            <th>Category</th>
            <th>Branch</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody id="monthly-category-maintenance-list"></tbody>
      </table>
    </div>
    <div class="monthly-empty d-none" id="monthly-category-maintenance-empty"><i class="bi bi-tags"></i>
      <p>No inventory categories registered yet.</p>
    </div>
  </div>
</section>
<div class="modal fade" id="monthly-category-maintenance-modal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" id="monthly-category-maintenance-form">
      <div class="modal-header">
        <h5 class="modal-title" id="monthly-category-maintenance-title">Add inventory category</h5><button class="btn-close" type="button" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body"><input type="hidden" id="monthly-category-maintenance-id">
        <div class="mb-3"><label class="form-label">Category</label><input class="form-control" id="monthly-category-maintenance-name" maxlength="255" required></div>
        <div><label class="form-label">Branch</label><input class="form-control" id="monthly-category-maintenance-branch" maxlength="100" required></div>
      </div>
      <div class="modal-footer"><button class="btn btn-light" type="button" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" id="monthly-category-maintenance-save">Save category</button></div>
    </form>
  </div>
</div>