<div class="card daily-parameter-card border-primary-subtle shadow-sm rounded-4 mb-2">
    <div class="card-body p-4">
        <div class="daily-parameter-header">
            <div>
                <span class="daily-section-eyebrow"><i class="bi bi-clipboard2-check" aria-hidden="true"></i> Daily inspection</span>
                <h5 class="mb-1">Parameters and checklist items</h5>
                <p class="mb-0 text-body-secondary">Select a parameter to manage its What to Check and How to Check items.</p>
            </div>
            <button type="button" class="btn btn-primary daily-primary-action" id="daily-add-parameter"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add Parameter</button>
        </div>
        <div class="row g-2 daily-parameter-filters" aria-label="Filter parameters">
            <div class="col-12 col-md-4"><label class="visually-hidden" for="daily-search">Search parameters</label>
                <div class="input-group"><span class="input-group-text"><i class="bi bi-search" aria-hidden="true"></i></span><input id="daily-search" class="form-control" placeholder="Search parameter or location" autocomplete="off"></div>
            </div>
            <div class="col-6 col-md-4"><label class="visually-hidden" for="daily-branch">Filter by branch</label><select id="daily-branch" class="form-select">
                    <option value="">All branches</option>
                </select></div>
            <div class="col-6 col-md-4"><label class="visually-hidden" for="daily-category">Filter by category</label><select id="daily-category" class="form-select">
                    <option value="">All categories</option>
                </select></div>
        </div>
        <div id="daily-message" class="alert d-none" role="status" aria-live="polite"></div>
        <p class="daily-parameter-hint mb-2"><i class="bi bi-hand-index-thumb" aria-hidden="true"></i> Select a row to open its checklist.</p>
        <div class="table-responsive daily-parameter-table-wrap">
            <table class="table align-middle mb-0" aria-describedby="daily-parameter-table-description">
                <caption id="daily-parameter-table-description" class="visually-hidden">Daily inspection parameters. Select a parameter row to manage its checklist.</caption>
                <thead>
                    <tr>
                        <th scope="col">Code</th>
                        <th scope="col">Parameter</th>
                        <th scope="col">Category</th>
                        <th scope="col">Branch</th>
                        <th scope="col">Location</th>
                        <th scope="col" class="text-center">Items</th>
                        <th scope="col"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody id="daily-parameter-rows">
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Loading…</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
<div class="modal fade" id="dailyParameterModal" tabindex="-1" aria-labelledby="dailyParameterModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable">
        <form class="modal-content daily-maintenance-modal" id="daily-parameter-form">
            <div class="modal-header">
                <h5 class="modal-title" id="dailyParameterModalTitle">Daily Parameter</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body"><input name="id" type="hidden"><label class="form-label" for="daily-parameter-code">Parameter Code</label>
                <div class="input-group has-validation"><input id="daily-parameter-code" name="code" class="form-control" placeholder="e.g. FP-001" maxlength="55" required aria-describedby="daily-parameter-code-feedback daily-parameter-code-available"><button id="daily-generate-parameter-code" type="button" class="btn btn-outline-primary">Auto Generate</button>
                    <div id="daily-parameter-code-feedback" class="invalid-feedback"></div>
                    <div id="daily-parameter-code-available" class="valid-feedback">Code is available.</div>
                </div><label class="form-label mt-3" for="daily-parameter-name">Parameter name</label><input id="daily-parameter-name" name="parameter" class="form-control mb-3" required><label class="form-label" for="daily-parameter-category">Category</label><input id="daily-parameter-category" name="category" class="form-control mb-3" required><label class="form-label" for="daily-parameter-branch">Branch</label><select id="daily-parameter-branch" name="branch" class="form-select mb-3" required></select><label class="form-label" for="daily-parameter-location">Location <span class="text-body-secondary">(optional)</span></label><input id="daily-parameter-location" name="location" class="form-control">
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button id="daily-parameter-save" class="btn btn-primary" disabled>Save Parameter</button></div>
        </form>
    </div>
</div>
<div class="modal fade" id="dailyChecklistModal" tabindex="-1" aria-labelledby="dailyChecklistModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable">
        <form class="modal-content daily-maintenance-modal" id="daily-checklist-form">
            <div class="modal-header">
                <h5 class="modal-title" id="dailyChecklistModalTitle">Checklist Item</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body"><input name="id" type="hidden"><input name="parameter_id" type="hidden"><label class="form-label" for="daily-what-to-check">What to Check</label><input id="daily-what-to-check" name="what_to_check" class="form-control mb-3" required><label class="form-label" for="daily-how-to-check">How to Check <span class="text-body-secondary">(optional)</span></label><textarea id="daily-how-to-check" name="how_to_check" class="form-control" rows="5"></textarea></div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save Checklist Item</button></div>
        </form>
    </div>
</div>