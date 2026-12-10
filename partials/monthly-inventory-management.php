<section class="monthly-inventory" id="monthly-inventory-management">
    <div class="monthly-inventory-hero">
        <div><span class="monthly-eyebrow">Inventory control</span>
            <h4>Monthly Inventory</h4>
            <p>Manage inventory records across registered categories and branches.</p>
        </div>
        <div class="d-flex flex-wrap gap-2"><button class="btn btn-outline-primary" id="monthly-inventory-archived" type="button" disabled><i class="bi bi-archive me-1"></i>View archived inventory</button><button class="btn btn-outline-secondary" id="monthly-inventory-print" type="button" disabled><i class="bi bi-printer me-1"></i>Print Inventory Report</button><button class="btn btn-primary" id="monthly-inventory-add" type="button" disabled><i class="bi bi-plus-lg me-1"></i>Add item</button></div>
    </div>
    <div id="monthly-inventory-message" class="alert d-none" role="status"></div>
    <section class="monthly-inventory-card monthly-inventory-filters">
        <div class="row g-3 align-items-end">
            <div class="col-lg-5"><label class="form-label" for="monthly-inventory-form">Inventory Category</label><select class="form-select" id="monthly-inventory-form">
                    <option value="">Select an inventory category</option>
                </select></div>
            <div class="col-lg-5"><label class="form-label" for="monthly-inventory-search">Search inventory</label>
                <div class="input-group"><span class="input-group-text"><i class="bi bi-search"></i></span><input class="form-control" id="monthly-inventory-search" type="search" placeholder="Code, location, type, status, or remarks" disabled></div>
            </div>
            <div class="col-lg-2"><button class="btn btn-outline-secondary w-100" id="monthly-inventory-reset" type="button" disabled>Reset</button></div>
        </div>
        <div id="monthly-inventory-selected" class="monthly-selected-form d-none"></div>
    </section>
    <section class="monthly-inventory-card">
        <div class="monthly-inventory-table-title">
            <div>
                <h5>Inventory items</h5>
                <p id="monthly-inventory-count">Select a category to view its inventory.</p>
            </div>
        </div>
        <div class="table-responsive monthly-inventory-table-wrap">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Item code</th>
                        <th>Location</th>
                        <th>Type</th>
                        <th>Condition</th>
                        <th>Installed</th>
                        <th>Replaced</th>
                        <th>Remarks</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody id="monthly-inventory-list"></tbody>
            </table>
        </div>
        <div id="monthly-inventory-empty" class="monthly-empty"><i class="bi bi-box-seam"></i>
            <p>Select an inventory category to view its inventory.</p><button class="btn btn-sm btn-primary d-none" id="monthly-inventory-add-first" type="button">Add the first item</button>
        </div>
        <div class="inspection-table-footer mt-3 d-none" id="monthly-inventory-pagination"></div>
    </section>
</section>
<div class="modal fade" id="monthly-inventory-modal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form class="modal-content" id="monthly-inventory-form-modal">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title" id="monthly-inventory-modal-title">Add inventory item</h5>
                    <p class="small text-body-secondary mb-0" id="monthly-inventory-modal-form"></p>
                </div><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body"><input type="hidden" id="monthly-inventory-id">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Item code</label><input class="form-control" id="monthly-inventory-code" maxlength="100" required></div>
                    <div class="col-md-6"><label class="form-label">Location</label><input class="form-control" id="monthly-inventory-location" maxlength="255" required></div>
                    <div class="col-md-6"><label class="form-label">Type <small>(optional)</small></label><input class="form-control" id="monthly-inventory-type" maxlength="100" ></div>
                    <div class="col-md-6"><label class="form-label">Condition status</label><input class="form-control" id="monthly-inventory-condition" maxlength="50" required></div>
                    <div class="col-md-6"><label class="form-label">Date installed <small>(optional)</small></label><input class="form-control" id="monthly-inventory-installed" type="date"></div>
                    <div class="col-md-6"><label class="form-label">Date replaced <small>(optional)</small></label><input class="form-control" id="monthly-inventory-replaced" type="date"></div>
                    <div class="col-12"><label class="form-label">Comments / remarks <small>(optional)</small></label><textarea class="form-control" id="monthly-inventory-remarks" rows="3"></textarea></div>
                </div>
            </div>
            <div class="modal-footer"><button class="btn btn-light" type="button" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" id="monthly-inventory-save">Save item</button></div>
        </form>
    </div>
</div>
<div class="modal fade" id="monthly-inventory-archived-modal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title">Archived Inventory</h5>
                    <p class="small text-body-secondary mb-0" id="monthly-archived-category-label"></p>
                </div><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="input-group mb-3"><span class="input-group-text"><i class="bi bi-search"></i></span><input class="form-control" id="monthly-archived-search" placeholder="Search archived inventory"></div>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Code</th>
                                <th>Location</th>
                                <th>Type</th>
                                <th>Condition</th>
                                <th>Installed</th>
                                <th>Replaced</th>
                                <th>Remarks</th>
                                <th>Archived</th>
                                <th>By</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody id="monthly-archived-list"></tbody>
                    </table>
                </div>
                <div class="inspection-table-footer d-none" id="monthly-archived-pagination"></div>
                <div id="monthly-archived-empty" class="monthly-empty d-none"><i class="bi bi-archive"></i>
                    <p>No archived items found.</p>
                </div>
            </div>
        </div>
    </div>
</div>