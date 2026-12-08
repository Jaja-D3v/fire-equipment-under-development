(function () {
  const endpoint = "backend/controller/DailyParameterMaintenanceController.php",
    rows = document.getElementById("daily-parameter-rows");
  if (!rows) return;
  const branch = document.getElementById("daily-branch"),
    category = document.getElementById("daily-category"),
    search = document.getElementById("daily-search");
  let data = [];
  const req = async (u, o) => {
    const r = await fetch(u, o);
    const p = await r.json();
    if (!r.ok || !p.success) throw Error(p.message || "Request failed.");
    return p;
  };
  function fill(select, values, key) {
    const selected = select.value;
    select.innerHTML = '<option value="">All ' + key + "es</option>";
    values.forEach((v) => {
      const x = document.createElement("option");
      x.value = v[key.toLowerCase()] || v.category;
      x.textContent = x.value;
      select.append(x);
    });
    if (Array.from(select.options).some((x) => x.value === selected))
      select.value = selected;
  }
  async function load() {
    const u = new URL(endpoint, location.href);
    u.searchParams.set("action", "list");
    u.searchParams.set("branch", branch.value);
    u.searchParams.set("category", category.value);
    u.searchParams.set("search", search.value);
    const p = await req(u);
    data = p.parameters;
    fill(branch, p.branches, "branch");
    fill(
      category,
      p.categories.map((x) => ({ category: x.category })),
      "category",
    );
    rows.innerHTML = data.length ? "" : "";
    data.forEach((x) => {
      const tr = document.createElement("tr");
      tr.innerHTML =
        "<td>" +
        (x.code || "No code assigned") +
        "</td><td>" +
        x.parameter +
        "</td><td>" +
        x.category +
        "</td><td>" +
        x.branch +
        "</td><td>" +
        (x.location || "—") +
        "</td><td>" +
        x.checklist_count +
        '</td><td><button class="btn btn-sm btn-outline-primary">Edit</button></td>';
      tr.querySelector("button").onclick = () => openParam(x);
      rows.append(tr);
    });
    if (!data.length)
      rows.innerHTML =
        '<tr><td colspan="7" class="text-center text-muted">No parameters found.</td></tr>';
  }
  const pm = new bootstrap.Modal("#dailyParameterModal"),
    cm = new bootstrap.Modal("#dailyChecklistModal");
  function openParam(x = {}) {
    const f = document.getElementById("daily-parameter-form");
    f.reset();
    Object.keys(x).forEach(
      (k) => f.elements[k] && (f.elements[k].value = x[k] || ""),
    );
    const s = f.elements.branch;
    s.innerHTML = branch.innerHTML;
    s.options[0].text = "Select branch";
    s.value = x.branch || branch.value;
    pm.show();
    setTimeout(
      () =>
        window.dailyParameterValidateCode &&
        window.dailyParameterValidateCode(),
      0,
    );
  }
  document.getElementById("daily-add-parameter").onclick = () => openParam();
  document.getElementById("daily-parameter-form").onsubmit = async (e) => {
    e.preventDefault();
    if (!(await window.dailyParameterValidateCode())) return;
    const b = new URLSearchParams(new FormData(e.target));
    b.set("action", "save_parameter");
    await req(endpoint, { method: "POST", body: b });
    pm.hide();
    load();
  };
  async function showChecklist(parameter) {
    const u = new URL(endpoint, location.href);
    u.searchParams.set("action", "checklist");
    u.searchParams.set("parameter_id", parameter.id);
    const p = await req(u);
    let panel = document.getElementById("daily-checklist-panel");
    if (!panel) {
      panel = document.createElement("section");
      panel.id = "daily-checklist-panel";
      panel.className = "card border-primary-subtle rounded-4 mt-4";
      document
        .querySelector("#daily-parameter-rows")
        .closest(".card")
        .after(panel);
    }
    panel.innerHTML =
      '<div class="card-body"><div class="d-flex justify-content-between mb-3"><div><h6>' +
      parameter.parameter +
      " — " +
      parameter.category +
      '</h6><small class="text-body-secondary">Checklist items for this parameter.</small></div><button class="btn btn-outline-primary">Add Checklist Item</button></div><table class="table"><thead><tr><th>What to Check</th><th>How to Check</th><th></th></tr></thead><tbody></tbody></table></div>';
    const body = panel.querySelector("tbody");
    if (!p.items.length)
      body.innerHTML =
        '<tr><td colspan="3" class="text-center text-muted">No checklist items configured.</td></tr>';
    p.items.forEach((item) => {
      const tr = document.createElement("tr");
      tr.innerHTML =
        '<td></td><td></td><td><button class="btn btn-sm btn-outline-primary">Edit</button></td>';
      tr.children[0].textContent = item.what_to_check;
      tr.children[1].textContent = item.how_to_check || "—";
      tr.querySelector("button").onclick = () => openChecklist(parameter, item);
      body.append(tr);
    });
    panel.querySelector(".btn-outline-primary").onclick = () =>
      openChecklist(parameter, {});
  }
  function openChecklist(parameter, item) {
    const f = document.getElementById("daily-checklist-form");
    f.reset();
    f.elements.id.value = item.id || "";
    f.elements.parameter_id.value = parameter.id;
    f.elements.what_to_check.value = item.what_to_check || "";
    f.elements.how_to_check.value = item.how_to_check || "";
    f.dataset.parameter = JSON.stringify(parameter);
    cm.show();
  }
  rows.addEventListener("click", (e) => {
    if (e.target.closest("button")) return;
    const tr = e.target.closest("tr");
    const index = Array.from(rows.children).indexOf(tr);
    if (data[index])
      showChecklist(data[index]).catch((err) => alert(err.message));
  });
  document.getElementById("daily-checklist-form").onsubmit = async (e) => {
    e.preventDefault();
    const b = new URLSearchParams(new FormData(e.target));
    b.set("action", "save_checklist");
    await req(endpoint, { method: "POST", body: b });
    cm.hide();
    showChecklist(JSON.parse(e.target.dataset.parameter));
    load();
  };
  [branch, category].forEach((x) => (x.onchange = load));
  search.oninput = () => setTimeout(load, 250);
  load().catch(
    (e) => (rows.innerHTML = '<tr><td colspan="7">' + e.message + "</td></tr>"),
  );
})();

/* Server-confirmed parameter-code availability; final save remains server-validated. */
(function () {
  const endpoint = "backend/controller/DailyParameterMaintenanceController.php";
  const form = document.getElementById("daily-parameter-form");
  const input = document.getElementById("daily-parameter-code");
  const feedback = document.getElementById("daily-parameter-code-feedback");
  const save = document.getElementById("daily-parameter-save");
  const generate = document.getElementById("daily-generate-parameter-code");
  if (!form || !input || !feedback || !save || !generate) return;
  let timer,
    requestVersion = 0,
    available = false;
  function state(kind, text) {
    input.classList.toggle("is-invalid", kind === "invalid");
    input.classList.toggle("is-valid", kind === "valid");
    feedback.textContent = text || "";
    available = kind === "valid";
    save.disabled = !available;
  }
  async function validate() {
    const code = input.value.trim();
    input.value = code;
    const version = ++requestVersion;
    if (code === "") {
      state("pending", "");
      return false;
    }
    if (code.length > 55) {
      state("invalid", "Parameter code must not exceed 55 characters.");
      return false;
    }
    state("pending", "");
    try {
      const url = new URL(endpoint, location.href);
      url.searchParams.set("action", "check_code");
      url.searchParams.set("code", code);
      url.searchParams.set("id", form.elements.id.value || "0");
      const response = await fetch(url);
      const payload = await response.json();
      if (version !== requestVersion) return false;
      if (!response.ok || !payload.success)
        throw Error(
          payload.message || "Code availability could not be verified.",
        );
      if (payload.available) {
        state("valid", "");
        return true;
      }
      state(
        "invalid",
        payload.message ||
          "This parameter code is already assigned. Enter a different code.",
      );
    } catch (error) {
      if (version !== requestVersion) return false;
      state(
        "invalid",
        "Code availability could not be verified. Try again before saving.",
      );
    }
    return false;
  }
  function scheduleValidation() {
    requestVersion++;
    state("pending", "");
    clearTimeout(timer);
    const code = input.value.trim();
    if (code === "") {
      state("pending", "");
      return;
    }
    timer = setTimeout(validate, 300);
  }
  input.addEventListener("input", scheduleValidation);
  input.addEventListener("blur", () => {
    clearTimeout(timer);
    validate();
  });
  generate.addEventListener("click", async () => {
    const version = ++requestVersion;
    clearTimeout(timer);
    state("pending", "");
    generate.disabled = true;
    try {
      const url = new URL(endpoint, location.href);
      url.searchParams.set("action", "generate_code");
      url.searchParams.set("id", form.elements.id.value || "0");
      const response = await fetch(url);
      const payload = await response.json();
      if (version !== requestVersion) return;
      if (!response.ok || !payload.success || !payload.code)
        throw Error(
          payload.message || "A parameter code could not be generated.",
        );
      input.value = payload.code;
      await validate();
    } catch (error) {
      if (version === requestVersion)
        state("invalid", "A parameter code could not be generated. Try again.");
    } finally {
      generate.disabled = false;
    }
  });
  document
    .getElementById("dailyParameterModal")
    .addEventListener("shown.coreui.modal", () => {
      clearTimeout(timer);
      requestVersion++;
      input.classList.remove("is-valid", "is-invalid");
      feedback.textContent = "";
      save.disabled = true;
      if (input.value.trim() !== "") validate();
    });
  window.dailyParameterValidateCode = validate;
})();

/* Presentation and keyboard enhancements. These reuse the existing request flow. */
(function () {
  const rows = document.getElementById("daily-parameter-rows");
  if (!rows) return;
  function decorateRows() {
    Array.from(rows.querySelectorAll("tr")).forEach((row, index) => {
      if (!row.children.length || row.dataset.dailyInteractive === "true")
        return;
      const parameterName = row.cells[1] && row.cells[1].textContent.trim();
      if (!parameterName || row.cells.length !== 7) return;
      row.dataset.dailyInteractive = "true";
      row.classList.add("daily-parameter-row");
      row.tabIndex = 0;
      row.setAttribute("role", "button");
      row.setAttribute("aria-label", "Open checklist for " + parameterName);
      row.setAttribute("aria-pressed", "false");
      const prompt = document.createElement("small");
      prompt.className = "daily-open-prompt";
      prompt.textContent = "Open checklist";
      row.cells[1].append(prompt);
      const chevron = document.createElement("i");
      chevron.className = "bi bi-chevron-right daily-row-chevron";
      chevron.setAttribute("aria-hidden", "true");
      row.cells[6].append(chevron);
    });
  }
  function selectRow(row) {
    rows.querySelectorAll(".daily-parameter-row").forEach((item) => {
      item.classList.toggle("is-selected", item === row);
      item.setAttribute("aria-pressed", String(item === row));
    });
  }
  rows.addEventListener("click", (event) => {
    const row = event.target.closest(".daily-parameter-row");
    if (row && !event.target.closest("button")) selectRow(row);
  });
  rows.addEventListener("keydown", (event) => {
    const row = event.target.closest(".daily-parameter-row");
    if (!row || (event.key !== "Enter" && event.key !== " ")) return;
    event.preventDefault();
    selectRow(row);
    row.click();
  });
  const observer = new MutationObserver(() => {
    decorateRows();
    const panel = document.getElementById("daily-checklist-panel");
    if (!panel || panel.dataset.dailyPolished === "true") return;
    panel.dataset.dailyPolished = "true";
    panel.classList.add("daily-checklist-panel");
    const body = panel.querySelector(".card-body");
    const heading = panel.querySelector("h6");
    const addButton = panel.querySelector(".btn-outline-primary");
    if (heading) {
      heading.classList.add("daily-checklist-title");
      heading.insertAdjacentHTML(
        "beforebegin",
        '<span class="daily-section-eyebrow"><i class="bi bi-list-check" aria-hidden="true"></i> Selected parameter</span>',
      );
    }
    if (addButton) {
      addButton.classList.remove("btn-outline-primary");
      addButton.classList.add("btn-primary");
      addButton.innerHTML =
        '<i class="bi bi-plus-lg" aria-hidden="true"></i> Add Checklist Item';
    }
    if (body) {
      const header = body.firstElementChild;
      if (header) {
        header.classList.add("daily-checklist-header");
        const controls = document.createElement("div");
        controls.className = "daily-checklist-actions";
        const back = document.createElement("button");
        back.type = "button";
        back.className = "btn btn-light";
        back.innerHTML =
          '<i class="bi bi-arrow-left" aria-hidden="true"></i> All Parameters';
        back.addEventListener("click", () => {
          panel.remove();
          rows.querySelectorAll(".daily-parameter-row").forEach((item) => {
            item.classList.remove("is-selected");
            item.setAttribute("aria-pressed", "false");
          });
          document
            .querySelector(".daily-parameter-card")
            .scrollIntoView({ behavior: "smooth", block: "start" });
        });
        controls.append(back);
        if (addButton) controls.append(addButton);
        header.append(controls);
      }
      const table = body.querySelector("table");
      if (table) {
        table.classList.add("daily-checklist-table");
        const wrap = document.createElement("div");
        wrap.className = "table-responsive daily-checklist-table-wrap";
        table.before(wrap);
        wrap.append(table);
      }
    }
  });
  observer.observe(document.body, { childList: true, subtree: true });
  decorateRows();
})();
