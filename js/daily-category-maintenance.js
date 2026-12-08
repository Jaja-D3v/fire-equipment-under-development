(() => {
  const endpoint = "backend/controller/DailyParameterMaintenanceController.php";
  const form = document.querySelector("#daily-category-setup-form");
  if (!form) return;
  const branch = form.querySelector("#daily-setup-branch"),
    category = form.querySelector("#daily-setup-category-select"),
    categoryName = form.querySelector("#daily-setup-category"),
    categoryLocation = form.querySelector("#daily-setup-location"),
    locationWrap = form.querySelector("#daily-setup-location-wrap"),
    qrCode = form.querySelector("#daily-setup-qr"),
    qrWrap = form.querySelector("#daily-setup-qr-wrap"),
    parameters = form.querySelector("#daily-setup-parameters"),
    message = document.querySelector("#daily-category-message"),
    save = document.querySelector("#daily-save-category-setup");
  const escape = (value) =>
    String(value ?? "").replace(
      /[&<>\"]/g,
      (character) =>
        ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" })[character],
    );
  const show = (text, type = "success") => {
    message.textContent = text;
    message.className = `alert alert-${type}`;
  };
  async function request(url, options) {
    const response = await fetch(url, options);
    const payload = await response.json().catch(() => null);
    if (!response.ok || !payload?.success)
      throw Error(payload?.message || "Request failed.");
    return payload;
  }
  const get = (action, values = {}) => {
    const url = new URL(endpoint, window.location.href);
    url.searchParams.set("action", action);
    Object.entries(values).forEach(([key, value]) =>
      url.searchParams.set(key, value),
    );
    return request(url);
  };
  function checklistRow(item = {}) {
    const row = document.createElement("div");
    row.dataset.id = item.id || "";
    row.className = "border rounded-3 bg-body-tertiary p-3";
    row.innerHTML = `<div class="row g-2"><div class="col-md-5"><label class="form-label small">What to Check</label><input class="form-control" data-what maxlength="255" required placeholder="What should be checked?" value="${escape(item.what_to_check || "")}"></div><div class="col-md-6"><label class="form-label small">How to Check</label><input class="form-control" data-how required placeholder="How should it be checked?" value="${escape(item.how_to_check || "")}"></div><div class="col-md-1 d-flex align-items-end"><button type="button" class="btn btn-outline-danger w-100" aria-label="Remove checklist item"><i class="bi bi-x-lg"></i></button></div></div>`;
    row.querySelector("button").onclick = () => {
      if (row.parentElement.children.length > 1) row.remove();
    };
    return row;
  }
  function parameterCard(data = {}) {
    const card = document.createElement("article");
    card.dataset.id = data.id || "";
    card.className = "border rounded-4 p-3 p-lg-4 bg-white shadow-sm";
    card.innerHTML = `<div class="d-flex justify-content-between align-items-center gap-2 mb-3"><h6 class="mb-0">Parameter</h6><button type="button" class="btn btn-sm btn-outline-danger" data-remove-parameter>Remove</button></div><div class="row g-3"><div class="col-md-6"><label class="form-label">Parameter Name</label><input class="form-control" data-parameter maxlength="150" required placeholder="e.g. Main fire pump" value="${escape(data.parameter || "")}"></div><div class="col-md-6"><label class="form-label">Location <span class="text-body-secondary">(optional)</span></label><input class="form-control" data-location maxlength="255" placeholder="Defaults to category location" value="${escape(data.location || "")}"></div></div><div class="d-flex justify-content-between align-items-center mt-4 mb-2"><div><h6 class="mb-0">Checklist items</h6><small class="text-body-secondary">At least one complete item is required.</small></div><button type="button" class="btn btn-sm btn-outline-primary" data-add-item><i class="bi bi-plus-lg"></i> Add item</button></div><div class="vstack gap-2" data-items></div>`;
    const items = card.querySelector("[data-items]");
    (data.checklist?.length ? data.checklist : [{}]).forEach((item) =>
      items.append(checklistRow(item)),
    );
    card.querySelector("[data-add-item]").onclick = () =>
      items.append(checklistRow());
    card.querySelector("[data-remove-parameter]").onclick = () => {
      if (parameters.children.length > 1) card.remove();
    };
    return card;
  }
  function updateCategoryMode() {
    const creating = category.value === "new";
    categoryName.closest(".col-md-4").classList.toggle("d-none", !creating);
    locationWrap.classList.toggle("d-none", !creating);
    qrWrap.classList.toggle("d-none", !creating);
    categoryName.required = creating;
    categoryLocation.required = creating;
    qrCode.required = creating;
    if (creating && !categoryLocation.value)
      categoryLocation.value = "Unspecified";
    if (!creating) {
      qrCode.readOnly = false;
      qrCode.classList.remove("bg-body-tertiary");
    }
  }
  async function loadOptions() {
    const data = await get("category_options", { branch: branch.value });
    if (!branch.options.length || branch.options.length === 1) {
      data.branches.forEach((item) =>
        branch.insertAdjacentHTML(
          "beforeend",
          `<option value="${escape(item.branch)}">${escape(item.branch)}</option>`,
        ),
      );
    }
    category.innerHTML =
      '<option value="">Select category</option><option value="new">Create a new category</option>';
    data.categories.forEach((item) =>
      category.insertAdjacentHTML(
        "beforeend",
        `<option value="${item.category_id}">${escape(item.category)} — ${escape(item.location)}</option>`,
      ),
    );
    category.disabled = !branch.value;
  }
  function collectParameters() {
    return Array.from(parameters.children).map((card) => ({
      id: card.dataset.id || "",
      parameter: card.querySelector("[data-parameter]").value.trim(),
      location: card.querySelector("[data-location]").value.trim(),
      checklist: Array.from(card.querySelectorAll("[data-items] > div")).map(
        (row) => ({
          id: row.dataset.id || "",
          what_to_check: row.querySelector("[data-what]").value.trim(),
          how_to_check: row.querySelector("[data-how]").value.trim(),
        }),
      ),
    }));
  }
  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    if (!form.reportValidity()) return;
    const editing = category.value && category.value !== "new";
    const payload = {
      action: editing ? "save_category_edit" : "save_category_configuration",
      branch: branch.value,
      category_id: editing ? category.value : "",
      category: categoryName.value.trim(),
      category_location: categoryLocation.value.trim() || "Unspecified",
      qr_code: qrCode.value.trim(),
      parameters_json: JSON.stringify(collectParameters()),
    };
    save.disabled = true;
    try {
      const result = await request(endpoint, {
        method: "POST",
        body: new URLSearchParams(payload),
      });
      show(result.message);
      if (editing) await loadEdit(category.value);
      else {
        form.reset();
        parameters.innerHTML = "";
        parameters.append(parameterCard());
        category.innerHTML = '<option value="">Select a branch first</option>';
        category.disabled = true;
        updateCategoryMode();
      }
    } catch (error) {
      show(error.message, "danger");
    } finally {
      save.disabled = false;
    }
  });
  async function reuseLocationQr() {
    if (
      category.value !== "new" ||
      !branch.value ||
      !categoryLocation.value.trim()
    )
      return;
    try {
      const data = await get("category_location_qr", {
        branch: branch.value,
        location: categoryLocation.value.trim(),
      });
      if (data.qr_code) {
        qrCode.value = data.qr_code;
        qrCode.readOnly = true;
        qrCode.classList.add("bg-body-tertiary");
      } else {
        qrCode.value = "";
        qrCode.readOnly = false;
        qrCode.classList.remove("bg-body-tertiary");
      }
    } catch (error) {
      show(error.message, "danger");
    }
  }
  branch.addEventListener("change", () =>
    loadOptions().catch((error) => show(error.message, "danger")),
  );
  async function loadEdit(id) {
    const data = await get("category_edit", { category_id: id });
    const item = data.category;
    categoryName.closest(".col-md-4").classList.remove("d-none");
    locationWrap.classList.remove("d-none");
    qrWrap.classList.remove("d-none");
    categoryName.required = true;
    categoryName.value = item.category;
    categoryLocation.value = item.location;
    categoryLocation.readOnly = true;
    qrCode.value = item.qr_code;
    qrCode.readOnly = true;
    qrCode.classList.add("bg-body-tertiary");
    parameters.innerHTML = "";
    item.parameters.forEach((parameter) =>
      parameters.append(parameterCard(parameter)),
    );
  }
  category.addEventListener("change", () => {
    updateCategoryMode();
    if (category.value && category.value !== "new")
      loadEdit(category.value).catch((error) => show(error.message, "danger"));
    if (category.value === "new") {
      categoryLocation.readOnly = false;
      reuseLocationQr();
    }
  });
  categoryLocation.addEventListener("blur", reuseLocationQr);
  document.querySelector("#daily-add-setup-parameter").onclick = () =>
    parameters.append(parameterCard());
  parameters.append(parameterCard());
  updateCategoryMode();
  loadOptions().catch((error) => show(error.message, "danger"));
})();
